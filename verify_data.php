<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';

try {
    $db = Database::getInstance();
    
    echo "<h2>Database Population Summary</h2>";
    
    // Get counts for all main tables
    $tables = [
        'users' => 'SELECT COUNT(*) as count FROM users',
        'categories' => 'SELECT COUNT(*) as count FROM categories',
        'suppliers' => 'SELECT COUNT(*) as count FROM suppliers',
        'warehouses' => 'SELECT COUNT(*) as count FROM warehouses',
        'products' => 'SELECT COUNT(*) as count FROM products',
        'product_inventory' => 'SELECT COUNT(*) as count FROM product_inventory',
        'purchase_orders' => 'SELECT COUNT(*) as count FROM purchase_orders',
        'purchase_order_items' => 'SELECT COUNT(*) as count FROM purchase_order_items',
        'sales_orders' => 'SELECT COUNT(*) as count FROM sales_orders',
        'sales_order_items' => 'SELECT COUNT(*) as count FROM sales_order_items'
    ];
    
    echo "<table border='1' cellpadding='10'><tr><th>Table</th><th>Records</th></tr>";
    
    foreach ($tables as $table => $query) {
        $result = $db->fetchOne($query);
        $count = $result['count'] ?? 0;
        echo "<tr><td><strong>$table</strong></td><td>" . $count . "</td></tr>";
    }
    
    echo "</table>";
    
    // Show sample products
    echo "<h3>Sample Products Loaded:</h3>";
    $products = $db->fetchAll("SELECT id, sku, name, selling_price, cost_price FROM products LIMIT 10");
    
    if ($products) {
        echo "<ul>";
        foreach ($products as $product) {
            $profit = $product['selling_price'] - $product['cost_price'];
            echo "<li><strong>" . $product['sku'] . "</strong> - " . $product['name'] . " (SLL " . number_format($product['selling_price']) . ", Cost: SLL " . number_format($product['cost_price']) . ", Margin: SLL " . number_format($profit) . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>No products found!</p>";
    }
    
    // Show sample purchase orders
    echo "<h3>Purchase Orders Loaded:</h3>";
    $pos = $db->fetchAll("SELECT id, po_number, status, total_amount FROM purchase_orders LIMIT 5");
    
    if ($pos) {
        echo "<ul>";
        foreach ($pos as $po) {
            echo "<li><strong>" . $po['po_number'] . "</strong> - Status: " . $po['status'] . " (SLL " . number_format($po['total_amount']) . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>No purchase orders found.</p>";
    }
    
    // Show sample sales orders
    echo "<h3>Sales Orders Loaded:</h3>";
    $sos = $db->fetchAll("SELECT id, order_number, status, total_amount FROM sales_orders LIMIT 5");
    
    if ($sos) {
        echo "<ul>";
        foreach ($sos as $so) {
            echo "<li><strong>" . $so['order_number'] . "</strong> - Status: " . $so['status'] . " (SLL " . number_format($so['total_amount']) . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>No sales orders found.</p>";
    }
    
    echo "<hr>";
    echo "<p><a href='index.php?page=dashboard'>Go to Dashboard</a> | <a href='index.php?page=products'>View Products</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
