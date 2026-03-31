<?php
require_once 'config.php';
require_once 'classes/Database.php';

echo "<h2>Product Creation Diagnostic Report</h2>";

// Test 1: Database connection
echo "<h3>1. Database Connection</h3>";
try {
    $db = Database::getInstance();
    $test = $db->fetchOne("SELECT 1 as connection_status");
    echo "✓ Database connected successfully<br><br>";
} catch (Exception $e) {
    echo "✗ Connection failed: " . $e->getMessage() . "<br><br>";
    exit;
}

// Test 2: Products table structure
echo "<h3>2. Products Table Structure</h3>";
try {
    $columns = $db->fetchAll("DESCRIBE products");
    echo "✓ Products table found with " . count($columns) . " columns:<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        $default = isset($col['Default']) ? $col['Default'] : 'NULL';
        echo "<tr><td><strong>{$col['Field']}</strong></td><td>{$col['Type']}</td><td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td><td>$default</td></tr>";
    }
    echo "</table><br>";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br><br>";
    exit;
}

// Test 3: Test INSERT with prepared statement
echo "<h3>3. INSERT Statement Test</h3>";
try {
    $testSKU = 'DIAG-' . time();
    $testData = [
        'sku' => $testSKU,
        'name' => 'Diagnostic Test Product',
        'description' => 'Testing product insertion',
        'category_id' => 1,
        'barcode' => '',
        'rfid_tag' => '',
        'unit' => 'piece',
        'min_stock_level' => 0,
        'max_stock_level' => 100,
        'reorder_point' => 10,
        'selling_price' => 1000,
        'cost_price' => 500,
        'wholesale_price' => 750,
        'weight' => 0.5,
        'dimensions' => '10x10x10',
        'batch_number' => 'BATCH-001',
        'expiry_date' => null,
        'status' => 'active'
    ];
    
    echo "Testing SQL INSERT with parameters:<br>";
    echo "<pre>";
    
    $columns = array_keys($testData);
    $placeholders = ':' . implode(', :', $columns);
    $columnsStr = implode(', ', $columns);
    
    $sql = "INSERT INTO products ($columnsStr) VALUES ($placeholders)";
    echo "SQL: $sql\n\n";
    echo "Parameters:\n";
    foreach ($testData as $key => $value) {
        $displayValue = $value === null ? 'NULL' : $value;
        echo "  :$key = '$displayValue'\n";
    }
    echo "</pre>";
    
    // Execute the insert
    $conn = $db->getConnection();
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute($testData);
    
    if ($result) {
        $lastId = $conn->lastInsertId();
        echo "✓ INSERT executed successfully (ID: $lastId)<br>";
        
        // Verify the record was created
        $verify = $db->fetchOne("SELECT * FROM products WHERE id = ?", [$lastId]);
        if ($verify) {
            echo "✓ Record verified in database<br>";
            echo "<details><summary>Record details</summary>";
            echo "<pre>" . print_r($verify, true) . "</pre></details>";
        } else {
            echo "✗ Record not found after insert!<br>";
        }
    } else {
        echo "✗ INSERT failed<br>";
    }
    
} catch (Throwable $e) {
    echo "✗ Error during INSERT test: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<br>";

// Test 4: Show existing products
echo "<h3>4. Existing Products in Database</h3>";
try {
    $count = $db->fetchOne("SELECT COUNT(*) as total FROM products");
    echo "Total products in database: " . $count['total'] . "<br><br>";
    
    if ($count['total'] > 0) {
        $products = $db->fetchAll("SELECT id, sku, name, status FROM products ORDER BY id DESC LIMIT 10");
        echo "Last 10 products:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>SKU</th><th>Name</th><th>Status</th></tr>";
        foreach ($products as $prod) {
            echo "<tr><td>{$prod['id']}</td><td>{$prod['sku']}</td><td>{$prod['name']}</td><td>{$prod['status']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "⚠ No products found in database!";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

echo "<br><h3>5. Categories Check</h3>";
try {
    $catCount = $db->fetchOne("SELECT COUNT(*) as total FROM categories");
    echo "Categories in database: " . $catCount['total'] . "<br>";
    
    if ($catCount['total'] > 0) {
        $cats = $db->fetchAll("SELECT id, name FROM categories LIMIT 5");
        foreach ($cats as $cat) {
            echo "  - ID {$cat['id']}: {$cat['name']}<br>";
        }
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

?>
