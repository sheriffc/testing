<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Product.php';

echo "<h2>Product Update Test</h2>";

$db = Database::getInstance();

// Get first product
$product = $db->fetchOne("SELECT * FROM products LIMIT 1");
if (!$product) {
    echo "No products found in database";
    exit;
}

echo "Testing update on product ID: " . $product['id'] . " (SKU: " . $product['sku'] . ")<br><br>";

// Simulate the POST data that would come from the form
$_POST = [
    'product_id' => $product['id'],
    'action' => 'update_product',
    'sku' => $product['sku'] . '-UPDATED',
    'name' => $product['name'] . ' Updated',
    'description' => $product['description'] . ' - TEST UPDATE',
    'category_id' => $product['category_id'],
    'barcode' => $product['barcode'] ?? '',
    'unit' => $product['unit'],
    'min_stock_level' => $product['min_stock_level'] ?? 0,
    'max_stock_level' => $product['max_stock_level'] ?? 0,
    'reorder_point' => $product['reorder_point'] ?? 0,
    'selling_price' => $product['selling_price'],
    'cost_price' => $product['cost_price'],
    'status' => 'active',
    'wholesale_price' => '',  // Empty optional field
    'weight' => '',           // Empty optional field
    'expiry_date' => '',      // Empty optional date field
    'dimensions' => '',       // Empty optional field
    'batch_number' => ''      // Empty optional field
];

echo "Testing with POST data:<br>";
echo "<pre>";
foreach ($_POST as $k => $v) {
    $displayValue = $v === '' ? '(empty string)' : htmlspecialchars($v);
    echo "$k => $displayValue\n";
}
echo "</pre><br>";

try {
    // Normalize empty strings to NULL for decimal and date fields
    $wholesale_price = !empty($_POST['wholesale_price']) ? $_POST['wholesale_price'] : null;
    $weight = !empty($_POST['weight']) ? $_POST['weight'] : null;
    $dimensions = !empty($_POST['dimensions']) ? $_POST['dimensions'] : null;
    $batch_number = !empty($_POST['batch_number']) ? $_POST['batch_number'] : null;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

    $data = [
        'sku' => $_POST['sku'],
        'name' => $_POST['name'],
        'description' => $_POST['description'] ?? '',
        'category_id' => $_POST['category_id'],
        'barcode' => $_POST['barcode'] ?? '',
        'unit' => $_POST['unit'],
        'min_stock_level' => $_POST['min_stock_level'] ?? 0,
        'max_stock_level' => $_POST['max_stock_level'] ?? 0,
        'reorder_point' => $_POST['reorder_point'] ?? 0,
        'selling_price' => $_POST['selling_price'],
        'cost_price' => $_POST['cost_price'],
        'status' => $_POST['status'] ?? 'active',
        'weight' => $weight,
        'expiry_date' => $expiry_date,
        'dimensions' => $dimensions,
        'batch_number' => $batch_number,
        'wholesale_price' => $wholesale_price
    ];

    echo "Data array prepared:<br>";
    echo "<pre>";
    foreach ($data as $k => $v) {
        $displayValue = $v === null ? 'NULL' : htmlspecialchars((string)$v);
        echo "$k => $displayValue\n";
    }
    echo "</pre><br>";

    // Create Product class and update
    $prod = new Product();
    $result = $prod->update($_POST['product_id'], $data);
    
    echo "<div style='color: green; font-weight: bold;'>✓ SUCCESS! Product updated (rows affected: $result)</div><br>";
    
    // Verify the update
    $updated = $db->fetchOne("SELECT * FROM products WHERE id = ?", [$_POST['product_id']]);
    if ($updated) {
        echo "Product data after update:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($updated as $k => $v) {
            $displayValue = $v === null ? 'NULL' : htmlspecialchars($v);
            echo "<tr><td><strong>$k</strong></td><td>$displayValue</td></tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>✗ ERROR: " . $e->getMessage() . "</div>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

?>
