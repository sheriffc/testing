<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/SalesOrder.php';

echo "<h2>Sales Order Creation Test</h2>";

$db = Database::getInstance();

// Get a valid customer and warehouse
$customer = $db->fetchOne("SELECT id FROM customers WHERE status = 'active' LIMIT 1");
$warehouse = $db->fetchOne("SELECT id FROM warehouses WHERE status = 'active' LIMIT 1");
$product = $db->fetchOne("SELECT id FROM products WHERE status = 'active' LIMIT 1");

if (!$customer || !$warehouse || !$product) {
    echo "Missing test data (customer, warehouse, or product)";
    exit;
}

echo "Test Data:<br>";
echo "- Customer ID: " . $customer['id'] . "<br>";
echo "- Warehouse ID: " . $warehouse['id'] . "<br>";
echo "- Product ID: " . $product['id'] . "<br><br>";

// Simulate what the POST handler currently does
echo "<h3>Current POST Handler (Missing Items Processing)</h3>";
try {
    $_SESSION['user_id'] = 1; // Set user ID for logging
    
    $salesOrder = new SalesOrder();
    
    // This is what the current POST handler does
    $orderId = $salesOrder->create([
        'customer_id' => $customer['id'],
        'warehouse_id' => $warehouse['id'],
        'order_date' => date('Y-m-d'),
        'notes' => 'Test order from test script'
    ]);
    
    echo "✓ Sales order created with ID: <strong>$orderId</strong><br>";
    
    // Check if items were added
    $order = $salesOrder->getById($orderId);
    echo "Order items count: " . count($order['items']) . "<br>";
    
    if (empty($order['items'])) {
        echo "<span style='color: red;'><strong>✗ PROBLEM: No items were added to the order!</strong></span><br>";
        echo "The POST handler is missing code to process the items JSON array.<br><br>";
    }
    
    // Now demonstrate what SHOULD happen - add an item
    echo "<h3>What Should Happen - addItem() Method</h3>";
    
    $itemData = [
        'product_id' => $product['id'],
        'warehouse_id' => $warehouse['id'],
        'quantity_ordered' => 5,
        'unit_price' => 5000
    ];
    
    echo "Adding item to order:<br>";
    foreach ($itemData as $k => $v) {
        echo "  $k => $v<br>";
    }
    
    $itemId = $salesOrder->addItem($orderId, $itemData);
    echo "<br>✓ Item added with ID: <strong>$itemId</strong><br>";
    
    // Verify
    $updatedOrder = $salesOrder->getById($orderId);
    echo "Order items count after addItem(): " . count($updatedOrder['items']) . "<br>";
    
    if (count($updatedOrder['items']) > 0) {
        echo "<span style='color: green;'><strong>✓ Items are now in the order!</strong></span>";
    }
    
} catch (Exception $e) {
    echo "<span style='color: red;'><strong>✗ ERROR:</strong> " . $e->getMessage() . "</span>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

?>
