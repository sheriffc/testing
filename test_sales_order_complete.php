<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/SalesOrder.php';

echo "<h2>Sales Order Creation - FIXED POST Handler Test</h2>";

$db = Database::getInstance();
$_SESSION['user_id'] = 1;

// Get test data
$warehouse = $db->fetchOne("SELECT id FROM warehouses WHERE status = 'active' LIMIT 1");
$product1 = $db->fetchOne("SELECT id, selling_price FROM products WHERE status = 'active' LIMIT 1");
$product2 = $db->fetchOne("SELECT id, selling_price FROM products WHERE status = 'active' LIMIT 1 OFFSET 1");

if (!$warehouse || !$product1 || !$product2) {
    echo "Missing test data";
    exit;
}

echo "Test Setup:<br>";
echo "- Warehouse ID: " . $warehouse['id'] . "<br>";
echo "- Product 1 ID: " . $product1['id'] . " (Price: SLL " . $product1['selling_price'] . ")<br>";
echo "- Product 2 ID: " . $product2['id'] . " (Price: SLL " . $product2['selling_price'] . ")<br><br>";

// Simulate the POST request from sales_order_add.php form
echo "<h3>Simulating Form Submission</h3>";
$_POST = [
    'customer_id' => '',  // Optional
    'warehouse_id' => $warehouse['id'],
    'order_date' => date('Y-m-d'),
    'notes' => 'Test order from automated test',
    'tax_amount' => 50000,      // SLL 50,000 tax
    'discount_amount' => 10000, // SLL 10,000 discount
    'items' => json_encode([
        [
            'product_id' => $product1['id'],
            'quantity' => 5,
            'unit_price' => $product1['selling_price']
        ],
        [
            'product_id' => $product2['id'],
            'quantity' => 3,
            'unit_price' => $product2['selling_price']
        ]
    ])
];

echo "POST data simulated:<br>";
echo "- warehouse_id: " . $_POST['warehouse_id'] . "<br>";
echo "- order_date: " . $_POST['order_date'] . "<br>";
echo "- tax_amount: SLL " . $_POST['tax_amount'] . "<br>";
echo "- discount_amount: SLL " . $_POST['discount_amount'] . "<br>";
echo "- items: 2 items in JSON format<br><br>";

try {
    // Execute the FIXED POST handler logic
    $salesOrder = new SalesOrder();
    
    // Normalize empty strings to NULL for optional fields
    $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
    $tax_amount = !empty($_POST['tax_amount']) ? $_POST['tax_amount'] : 0;
    $discount_amount = !empty($_POST['discount_amount']) ? $_POST['discount_amount'] : 0;

    // Validate items exist
    if (empty($_POST['items'])) {
        throw new Exception('Sales order must have at least one item');
    }

    echo "Creating sales order...<br>";
    
    $orderId = $salesOrder->create([
        'customer_id' => $customer_id,
        'warehouse_id' => $_POST['warehouse_id'],
        'order_date' => $_POST['order_date'],
        'notes' => $_POST['notes'] ?? '',
        'tax_amount' => $tax_amount,
        'discount_amount' => $discount_amount
    ]);
    
    echo "✓ Sales order created with ID: <strong>$orderId</strong><br>";

    // Process order items
    $items = json_decode($_POST['items'], true);
    if (is_array($items) && count($items) > 0) {
        echo "Adding " . count($items) . " items to order...<br>";
        
        foreach ($items as $index => $item) {
            $salesOrder->addItem($orderId, [
                'product_id' => $item['product_id'],
                'warehouse_id' => $_POST['warehouse_id'],
                'quantity_ordered' => $item['quantity'],
                'unit_price' => $item['unit_price']
            ]);
            
            $subtotal = $item['quantity'] * $item['unit_price'];
            echo "  ✓ Item " . ($index+1) . ": Product {$item['product_id']}, Qty {$item['quantity']}, Price SLL " . number_format($item['unit_price']) . " (Subtotal: SLL " . number_format($subtotal) . ")<br>";
        }
    }
    
    echo "<br>";

    // Verify the complete order
    $order = $salesOrder->getById($orderId);
    
    echo "<h3>Final Order Verification</h3>";
    echo "- Order ID: " . $order['id'] . "<br>";
    echo "- Order Number: " . $order['order_number'] . "<br>";
    echo "- Status: " . $order['status'] . "<br>";
    echo "- Order Date: " . $order['order_date'] . "<br>";
    echo "- Items: " . count($order['items']) . " item(s)<br>";
    echo "- Tax: SLL " . number_format($order['tax_amount']) . "<br>";
    echo "- Discount: SLL " . number_format($order['discount_amount']) . "<br>";
    
    // Calculate totals
    $subtotal = 0;
    foreach ($order['items'] as $orderItem) {
        $subtotal += $orderItem['quantity_ordered'] * $orderItem['unit_price'];
    }
    $total = $subtotal + $order['tax_amount'] - $order['discount_amount'];
    
    echo "- Subtotal: SLL " . number_format($subtotal) . "<br>";
    echo "- Total: SLL " . number_format($total) . "<br>";
    
    echo "<br>";
    
    if (count($order['items']) === 2) {
        echo "<strong style='color: green;'>✅ SUCCESS! Sales order created with all items saved to database!</strong>";
    } else {
        echo "<strong style='color: red;'>❌ ISSUE: Expected 2 items, got " . count($order['items']) . "</strong>";
    }
    
} catch (Exception $e) {
    echo "<strong style='color: red;'>❌ ERROR: " . $e->getMessage() . "</strong>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

?>
