<?php
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Product.php';

echo "<h2>Form Submission Simulation Test</h2>";

$db = Database::getInstance();

// Get first valid category
$category = $db->fetchOne("SELECT id, name FROM categories LIMIT 1");
echo "First category in database: ID " . $category['id'] . " - " . $category['name'] . "<br><br>";

// Simulate the POST data that would come from the form
$_POST = [
    'sku' => 'FORM-TEST-' . time(),
    'name' => 'Form Test Product',
    'description' => 'Testing form submission with valid category',
    'category_id' => $category['id'],  // Use the actual category ID
    'barcode' => '',
    'rfid_tag' => '',
    'unit' => 'piece',
    'min_stock_level' => 0,
    'max_stock_level' => 100,
    'reorder_point' => 10,
    'selling_price' => '5000',
    'cost_price' => '3000',
    'wholesale_price' => '',
    'weight' => '',
    'dimensions' => '',
    'batch_number' => '',
    'expiry_date' => '',
    'status' => 'active'
];

echo "Simulating POST with data:<br>";
echo "<table border='1' cellpadding='5'>";
foreach ($_POST as $key => $value) {
    $displayValue = $value === '' ? '(empty)' : htmlspecialchars($value);
    echo "<tr><td><strong>$key</strong></td><td>$displayValue</td></tr>";
}
echo "</table><br>";

// Now try to create the product
try {
    echo "Attempting to create product...<br>";
    
    // Prepare data exactly as the POST handler does
    $data = [
        'sku' => $_POST['sku'],
        'name' => $_POST['name'],
        'description' => $_POST['description'] ?? '',
        'category_id' => $_POST['category_id'],
        'barcode' => $_POST['barcode'] ?? '',
        'rfid_tag' => $_POST['rfid_tag'] ?? '',
        'unit' => $_POST['unit'],
        'min_stock_level' => $_POST['min_stock_level'] ?? 0,
        'max_stock_level' => $_POST['max_stock_level'] ?? 0,
        'reorder_point' => $_POST['reorder_point'] ?? 0,
        'selling_price' => $_POST['selling_price'],
        'cost_price' => $_POST['cost_price'],
        'wholesale_price' => $_POST['wholesale_price'] ?? null,
        'weight' => $_POST['weight'] ?? null,
        'dimensions' => $_POST['dimensions'] ?? null,
        'batch_number' => $_POST['batch_number'] ?? null,
        'expiry_date' => !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null,
        'status' => 'active'
    ];
    
    echo "Data array prepared:<br>";
    echo "<pre>" . print_r($data, true) . "</pre>";
    
    // Try to create
    $product = new Product();
    $productId = $product->create($data);
    
    echo "<div style='color: green;'><strong>✓ SUCCESS! Product created with ID: $productId</strong></div>";
    
    // Verify
    $verify = $db->fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
    if ($verify) {
        echo "Product verified in database<br>";
        echo "<table border='1' cellpadding='5'><tr><th>Field</th><th>Value</th></tr>";
        foreach ($verify as $k => $v) {
            echo "<tr><td>$k</td><td>".htmlspecialchars($v)."</td></tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red;'><strong>✗ ERROR:</strong> " . $e->getMessage() . "</div>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

?>
