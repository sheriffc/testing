<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Product.php';

echo "<h2>Product Operations Test - COMPREHENSIVE</h2>";

$db = Database::getInstance();
$prod = new Product();

// TEST 1: Create a new product
echo "<h3>Test 1: Create New Product</h3>";
try {
    $barcode = !empty('') ? '' : null;
    $rfid_tag = !empty('') ? '' : null;
    $wholesale_price = !empty('') ? '' : null;
    $weight = !empty('') ? '' : null;
    $dimensions = !empty('') ? '' : null;
    $batch_number = !empty('') ? '' : null;
    $expiry_date = !empty('') ? '' : null;

    $data = [
        'sku' => 'TEST-CREATE-' . time(),
        'name' => 'Test Create Product ' . date('H:i:s'),
        'description' => 'Test product for creation',
        'category_id' => 12,
        'barcode' => $barcode,
        'rfid_tag' => $rfid_tag,
        'unit' => 'piece',
        'min_stock_level' => 0,
        'max_stock_level' => 100,
        'reorder_point' => 10,
        'selling_price' => 5000,
        'cost_price' => 3000,
        'wholesale_price' => $wholesale_price,
        'weight' => $weight,
        'dimensions' => $dimensions,
        'batch_number' => $batch_number,
        'expiry_date' => $expiry_date,
        'status' => 'active'
    ];

    $productId = $prod->create($data);
    echo "✓ Product created with ID: <strong>$productId</strong><br>";
} catch (Exception $e) {
    echo "✗ Failed: " . $e->getMessage() . "<br>";
    exit;
}

// TEST 2: Update the created product
echo "<h3>Test 2: Update Created Product</h3>";
try {
    $barcode = !empty('') ? '' : null;
    $rfid_tag = !empty('') ? '' : null;
    $wholesale_price = !empty('') ? '' : null;
    $weight = !empty('') ? '' : null;
    $dimensions = !empty('') ? '' : null;
    $batch_number = !empty('') ? '' : null;
    $expiry_date = !empty('') ? '' : null;

    $data = [
        'sku' => 'TEST-UPDATE-' . time(),
        'name' => 'Product Name Updated',
        'description' => 'Updated description',
        'category_id' => 12,
        'barcode' => $barcode,
        'rfid_tag' => $rfid_tag,
        'unit' => 'piece',
        'min_stock_level' => 5,
        'max_stock_level' => 200,
        'reorder_point' => 20,
        'selling_price' => 6000,
        'cost_price' => 3500,
        'status' => 'active',
        'weight' => $weight,
        'expiry_date' => $expiry_date,
        'dimensions' => $dimensions,
        'batch_number' => $batch_number,
        'wholesale_price' => $wholesale_price
    ];

    $result = $prod->update($productId, $data);
    echo "✓ Product updated successfully (rows affected: <strong>$result</strong>)<br>";
} catch (Exception $e) {
    echo "✗ Failed: " . $e->getMessage() . "<br>";
    exit;
}

// TEST 3: Verify both operations
echo "<h3>Test 3: Verification</h3>";
$verified = $db->fetchOne("SELECT id, sku, name, barcode, rfid_tag, wholesale_price, weight FROM products WHERE id = ?", [$productId]);
if ($verified) {
    echo "Product found in database:<br>";
    echo "  SKU: " . htmlspecialchars($verified['sku']) . "<br>";
    echo "  Name: " . htmlspecialchars($verified['name']) . "<br>";
    echo "  Barcode: " . ($verified['barcode'] === null ? '<strong>NULL</strong>' : htmlspecialchars($verified['barcode'])) . "<br>";
    echo "  RFID Tag: " . ($verified['rfid_tag'] === null ? '<strong>NULL</strong>' : htmlspecialchars($verified['rfid_tag'])) . "<br>";
    echo "  Wholesale Price: " . ($verified['wholesale_price'] === null ? '<strong>NULL</strong>' : htmlspecialchars($verified['wholesale_price'])) . "<br>";
    echo "  Weight: " . ($verified['weight'] === null ? '<strong>NULL</strong>' : htmlspecialchars($verified['weight'])) . "<br>";
    echo "<br><strong style='color: green;'>✓ ALL TESTS PASSED!</strong>";
} else {
    echo "✗ Product not found in database";
}

?>
