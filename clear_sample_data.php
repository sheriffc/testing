<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';

try {
    $db = Database::getInstance();
    
    echo "<h2>Clearing Sample Data</h2>";
    
    // Delete in reverse FK dependency order
    $db->query("DELETE FROM purchase_order_items");
    echo "✓ Cleared purchase_order_items<br>";
    
    $db->query("DELETE FROM sales_order_items");
    echo "✓ Cleared sales_order_items<br>";
    
    $db->query("DELETE FROM purchase_orders");
    echo "✓ Cleared purchase_orders<br>";
    
    $db->query("DELETE FROM sales_orders");
    echo "✓ Cleared sales_orders<br>";
    
    $db->query("DELETE FROM product_inventory");
    echo "✓ Cleared product_inventory<br>";
    
    $db->query("DELETE FROM warehouse_zones");
    echo "✓ Cleared warehouse_zones<br>";
    
    $db->query("DELETE FROM products");
    echo "✓ Cleared products<br>";
    
    $db->query("DELETE FROM warehouses");
    echo "✓ Cleared warehouses<br>";
    
    $db->query("DELETE FROM suppliers");
    echo "✓ Cleared suppliers<br>";
    
    $db->query("DELETE FROM categories");
    echo "✓ Cleared categories<br>";
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✓ All sample data cleared!</strong></p>";
    echo "<p><a href='load_sample_data.php'>Reload Sample Data</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
