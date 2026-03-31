<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Product.php';

// Check if user is logged in
if (!$_SESSION['user_id']) {
    die("Not logged in");
}

$auth = new Auth();
$user = $auth->getCurrentUser();
$db = Database::getInstance();

echo "<h2>Testing Product Creation</h2>";

// Test 1: Check database connection
echo "<h3>1. Database Connection Test</h3>";
try {
    $result = $db->fetchOne("SELECT 1 as test");
    echo "✓ Database connection successful<br>";
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check products table exists and structure
echo "<h3>2. Products Table Structure</h3>";
try {
    $columns = $db->fetchAll("DESCRIBE products");
    echo "✓ Products table exists with " . count($columns) . " columns<br>";
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "✗ Error checking table: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3: Check categories exist
echo "<h3>3. Categories Available</h3>";
try {
    $categories = $db->fetchAll("SELECT id, name FROM categories ORDER BY name");
    echo "✓ Found " . count($categories) . " categories<br>";
    if (!empty($categories)) {
        echo "Sample: {$categories[0]['id']} - {$categories[0]['name']}<br>";
    } else {
        echo "⚠ No categories found - this will cause insert to fail!<br>";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

// Test 4: Try to create a test product
echo "<h3>4. Test Product Creation</h3>";
try {
    $product = new Product();
    
    $testData = [
        'sku' => 'TEST-' . time(),
        'name' => 'Test Product - ' . date('Y-m-d H:i:s'),
        'description' => 'Test product for debugging',
        'category_id' => 1,
        'barcode' => '',
        'rfid_tag' => '',
        'unit' => 'piece',
        'min_stock_level' => 0,
        'max_stock_level' => 100,
        'reorder_point' => 10,
        'selling_price' => 5000,
        'cost_price' => 3000,
        'wholesale_price' => null,
        'weight' => null,
        'dimensions' => null,
        'batch_number' => null,
        'expiry_date' => null,
        'status' => 'active'
    ];
    
    echo "Attempting to create product with data:<br>";
    echo "<pre>" . print_r($testData, true) . "</pre>";
    
    $productId = $product->create($testData);
    echo "✓ Product created successfully with ID: $productId<br>";
    
    // Verify it was created
    $created = $db->fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
    if ($created) {
        echo "✓ Product verified in database<br>";
        echo "Created product details:<br>";
        echo "<pre>" . print_r($created, true) . "</pre>";
    } else {
        echo "✗ Product not found in database after creation!<br>";
    }
    
} catch (Exception $e) {
    echo "✗ Error creating product: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

// Test 5: Check recent products in database
echo "<h3>5. Recent Products in Database</h3>";
try {
    $recent = $db->fetchAll("SELECT id, sku, name, status FROM products ORDER BY id DESC LIMIT 5");
    echo "✓ Found " . count($recent) . " recent products<br>";
    echo "<table border='1'><tr><th>ID</th><th>SKU</th><th>Name</th><th>Status</th></tr>";
    foreach ($recent as $prod) {
        echo "<tr><td>{$prod['id']}</td><td>{$prod['sku']}</td><td>{$prod['name']}</td><td>{$prod['status']}</td></tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

?>
