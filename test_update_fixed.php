<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Product.php';

echo "<h2>Product Update Test (FIXED)</h2>";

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
    'barcode' => '',  // Empty optional field with UNIQUE constraint
    'rfid_tag' => '', // Empty optional field with UNIQUE constraint
    'unit' => $product['unit'],
    'min_stock_level' => $product['min_stock_level'] ?? 0,
    'max_stock_level' => $product['max_stock_level'] ?? 0,
    'reorder_point' => $product['reorder_point'] ?? 0,
    'selling_price' => $product['selling_price'],
    'cost_price' => $product['cost_price'],
    'status' => 'active',
    'wholesale_price' => '',
    'weight' => '',
    'expiry_date' => '',
    'dimensions' => '',
    'batch_number' => ''
];

echo "Testing with POST data (empty optional fields):<br>";
echo "<pre>";
foreach ($_POST as $k => $v) {
    $displayValue = $v === '' ? '(empty string)' : htmlspecialchars($v);
    echo "$k => $displayValue\n";
}
echo "</pre><br>";

try {
    // Normalize empty strings to NULL for optional fields with UNIQUE constraints
    $barcode = !empty($_POST['barcode']) ? $_POST['barcode'] : null;
    $rfid_tag = !empty($_POST['rfid_tag']) ? $_POST['rfid_tag'] : null;
    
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
        'barcode' => $barcode,
        'rfid_tag' => $rfid_tag,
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

    echo "Data array prepared with NULL conversions:<br>";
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
    $updated = $db->fetchOne("SELECT id, sku, name, barcode, rfid_tag, warehouse_id FROM products WHERE id = ?", [$_POST['product_id']]);
    if ($updated) {
        echo "Product verified - SKU updated to: " . htmlspecialchars($updated['sku']) . "<br>";
        echo "Barcode is: " . ($updated['barcode'] === null ? 'NULL' : htmlspecialchars($updated['barcode'])) . "<br>";
        echo "RFID Tag is: " . ($updated['rfid_tag'] === null ? 'NULL' : htmlspecialchars($updated['rfid_tag'])) . "<br>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>✗ ERROR: " . $e->getMessage() . "</div>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

?>
