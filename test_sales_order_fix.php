<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/SalesOrder.php';

echo "<h2>Sales Order Items Issue - Root Cause Analysis</h2>";

$db = Database::getInstance();
$_SESSION['user_id'] = 1; // Simulated user

// Get test data
$warehouse = $db->fetchOne("SELECT id FROM warehouses WHERE status = 'active' LIMIT 1");
$product = $db->fetchOne("SELECT id FROM products WHERE status = 'active' LIMIT 1");

if (!$warehouse || !$product) {
    echo "Missing test data";
    exit;
}

echo "<h3>Issue: POST Handler Doesn't Process Items</h3>";
echo "When sales_order_add.php form is submitted:<br>";
echo "1. JavaScript collects items in array: orderItems[]<br>";
echo "2. Items are stringified as JSON: items = JSON.stringify(orderItems)<br>";
echo "3. Form submits via POST with hidden input: &lt;input name='items' value='{JSON}' /&gt;<br>";
echo "4. POST handler in index.php receives \$_POST['items']<br>";
echo "<br>";

echo "<strong style='color: red;'>BUT: POST handler calls \$salesOrder->create() and IGNORES \$_POST['items']!</strong>";
echo "<br><br>";

echo "Current handler code:<br>";
echo "<pre style='background: #f0f0f0; padding: 10px; border-left: 3px solid red;'>";
echo "case 'sales_order_add':<br>";
echo "    \$orderId = \$salesOrder->create([\n";
echo "        'customer_id' => \$_POST['customer_id'] ?? null,<br>";
echo "        'warehouse_id' => \$_POST['warehouse_id'],<br>";
echo "        'order_date' => \$_POST['order_date'],<br>";
echo "        'notes' => \$_POST['notes'] ?? ''<br>";
echo "    ]);<br>";
echo "    // ❌ MISSING: Process \$_POST['items']<br>";
echo "    // ❌ MISSING: Add each item via \$salesOrder->addItem()\n";
echo "</pre>";

echo "<br><h3>Solution: Complete POST Handler</h3>";
echo "The handler needs to:<br>";
echo "1. Create the sales order header<br>";
echo "2. Parse the items JSON array<br>";
echo "3. Call addItem() for each item<br>";
echo "4. Handle tax_amount and discount_amount fields<br>";

echo "<br><h3>Demonstration</h3>";
echo "Creating a sales order with proper item handling:<br><br>";

try {
    $salesOrder = new SalesOrder();
    
    // Create sales order
    $orderId = $salesOrder->create([
        'customer_id' => null,
        'warehouse_id' => $warehouse['id'],
        'order_date' => date('Y-m-d'),
        'notes' => 'Test order'
    ]);
    
    echo "✓ Order created: $orderId<br>";
    
    // Create sample items array (as would come from form)
    $items = [
        [
            'product_id' => $product['id'],
            'quantity_ordered' => 3,
            'unit_price' => 5000
        ],
        [
            'product_id' => $product['id'],
            'quantity_ordered' => 2,
            'unit_price' => 5000
        ]
    ];
    
    echo "Adding " . count($items) . " items to order...<br>";
    
    // Add items
    foreach ($items as $itemData) {
        $itemData['warehouse_id'] = $warehouse['id'];
        $itemId = $salesOrder->addItem($orderId, $itemData);
        echo "  ✓ Added item $itemId (Product: {$itemData['product_id']}, Qty: {$itemData['quantity_ordered']})<br>";
    }
    
    echo "<br>";
    
    // Verify
    $order = $salesOrder->getById($orderId);
    echo "Final order verification:<br>";
    echo "- Order ID: " . $order['id'] . "<br>";
    echo "- Order Number: " . $order['order_number'] . "<br>";
    echo "- Items in order: " . count($order['items']) . "<br>";
    
    if (count($order['items']) > 0) {
        echo "<br><strong style='color: green;'>✓ Items are properly saved!</strong><br>";
        echo "Each item has: product_name, sku, quantity_ordered, unit_price<br>";
    }
    
} catch (Exception $e) {
    echo "<span style='color: red;'><strong>ERROR: " . $e->getMessage() . "</strong></span>";
}

?>
