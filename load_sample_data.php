<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';

try {
    $db = Database::getInstance();
    
    echo "<h2>Stock Inventory - Sample Data Loader</h2>";
    echo "<p>Loading sample data...</p>";
    
    // Insert Categories
    $categories = [
        ['name' => 'Antibiotics'],
        ['name' => 'Pain Relief'],
        ['name' => 'Cold & Flu'],
        ['name' => 'Vitamins'],
        ['name' => 'First Aid'],
        ['name' => 'Skincare'],
        ['name' => 'Digestive']
    ];
    
    $categoryIds = [];
    foreach ($categories as $cat) {
        $result = $db->fetchOne("SELECT id FROM categories WHERE name = ?", [$cat['name']]);
        if (!$result) {
            $categoryIds[] = $db->insert('categories', $cat);
        } else {
            $categoryIds[] = $result['id'];
        }
    }
    echo "✓ Categories loaded<br>";
    
    // Insert Suppliers
    $suppliers = [
        ['name' => 'Freetown Pharmaceutical', 'phone' => '+232-76-123456', 'address' => 'Freetown, SL'],
        ['name' => 'West Africa Medical', 'phone' => '+232-88-654321', 'address' => 'Bo, SL'],
        ['name' => 'Global Health Suppliers', 'phone' => '+44-20-12345678', 'address' => 'UK'],
        ['name' => 'Makeni Health Co', 'phone' => '+232-77-987654', 'address' => 'Makeni, SL']
    ];
    
    $supplierIds = [];
    foreach ($suppliers as $sup) {
        $result = $db->fetchOne("SELECT id FROM suppliers WHERE name = ?", [$sup['name']]);
        if (!$result) {
            $supplierIds[] = $db->insert('suppliers', $sup);
        } else {
            $supplierIds[] = $result['id'];
        }
    }
    echo "✓ Suppliers loaded<br>";
    
    // Insert Warehouses  
    $warehouses = [
        ['name' => 'Main Warehouse', 'location' => 'Freetown', 'capacity' => 10000, 'status' => 'active'],
        ['name' => 'Northern Branch', 'location' => 'Makeni', 'capacity' => 5000, 'status' => 'active'],
        ['name' => 'Southern Branch', 'location' => 'Bo', 'capacity' => 3000, 'status' => 'active'],
        ['name' => 'Cold Storage', 'location' => 'Freetown', 'capacity' => 1000, 'status' => 'active']
    ];
    
    $warehouseIds = [];
    foreach ($warehouses as $wh) {
        $result = $db->fetchOne("SELECT id FROM warehouses WHERE name = ?", [$wh['name']]);
        if (!$result) {
            $warehouseIds[] = $db->insert('warehouses', $wh);
        } else {
            $warehouseIds[] = $result['id'];
        }
    }
    echo "✓ Warehouses loaded<br>";
    
    // Insert Zones for each warehouse
    foreach ($warehouseIds as $warehouseId) {
        for ($i = 1; $i <= 4; $i++) {
            $zone_code = chr(64 + ceil($i / 2)) . ($i % 2 ?: 2);
            $result = $db->fetchOne("SELECT id FROM warehouse_zones WHERE warehouse_id = ? AND zone_code = ?", [$warehouseId, $zone_code]);
            if (!$result) {
                $db->insert('warehouse_zones', ['warehouse_id' => $warehouseId, 'zone_code' => $zone_code]);
            }
        }
    }
    echo "✓ Warehouse zones loaded<br>";
    
    // Insert Products
    $products = [
        ['sku' => 'AMOX-500', 'name' => 'Amoxicillin 500mg', 'category_id' => $categoryIds[0], 'selling_price' => 2500, 'cost_price' => 1200, 'min_stock_level' => 100, 'max_stock_level' => 500, 'reorder_point' => 150, 'unit' => 'piece', 'status' => 'active'],
        ['sku' => 'PARAC-500', 'name' => 'Paracetamol 500mg', 'category_id' => $categoryIds[1], 'selling_price' => 1500, 'cost_price' => 600, 'min_stock_level' => 200, 'max_stock_level' => 800, 'reorder_point' => 300, 'unit' => 'piece', 'status' => 'active'],
        ['sku' => 'IBUPR-200', 'name' => 'Ibuprofen 200mg', 'category_id' => $categoryIds[1], 'selling_price' => 2000, 'cost_price' => 850, 'min_stock_level' => 100, 'max_stock_level' => 400, 'reorder_point' => 120, 'unit' => 'piece', 'status' => 'active'],
        ['sku' => 'VITC-1000', 'name' => 'Vitamin C 1000mg', 'category_id' => $categoryIds[3], 'selling_price' => 3000, 'cost_price' => 1400, 'min_stock_level' => 150, 'max_stock_level' => 600, 'reorder_point' => 200, 'unit' => 'piece', 'status' => 'active'],
        ['sku' => 'COFF-SYP', 'name' => 'Cough Syrup 100ml', 'category_id' => $categoryIds[2], 'selling_price' => 2800, 'cost_price' => 1200, 'min_stock_level' => 80, 'max_stock_level' => 300, 'reorder_point' => 100, 'unit' => 'liter', 'status' => 'active'],
        ['sku' => 'BAND-AIDE', 'name' => 'Bandage Pack', 'category_id' => $categoryIds[4], 'selling_price' => 1000, 'cost_price' => 400, 'min_stock_level' => 100, 'max_stock_level' => 500, 'reorder_point' => 150, 'unit' => 'pack', 'status' => 'active'],
        ['sku' => 'ALOE-GEL', 'name' => 'Aloe Vera Gel 200g', 'category_id' => $categoryIds[5], 'selling_price' => 4500, 'cost_price' => 2000, 'min_stock_level' => 50, 'max_stock_level' => 200, 'reorder_point' => 80, 'unit' => 'kg', 'status' => 'active'],
        ['sku' => 'ACID-50', 'name' => 'Antacid Tablets', 'category_id' => $categoryIds[6], 'selling_price' => 1800, 'cost_price' => 700, 'min_stock_level' => 120, 'max_stock_level' => 450, 'reorder_point' => 150, 'unit' => 'piece', 'status' => 'active']
    ];
    
    $productIds = [];
    foreach ($products as $prod) {
        $result = $db->fetchOne("SELECT id FROM products WHERE sku = ?", [$prod['sku']]);
        if (!$result) {
            $productIds[] = $db->insert('products', $prod);
        } else {
            $productIds[] = $result['id'];
        }
    }
    echo "✓ Products loaded<br>";
    
    // Insert Inventory
    foreach ($productIds as $productId) {
        foreach ($warehouseIds as $warehouseId) {
            $result = $db->fetchOne("SELECT id FROM product_inventory WHERE product_id = ? AND warehouse_id = ?", [$productId, $warehouseId]);
            if (!$result) {
                $zones = $db->fetchAll("SELECT id FROM warehouse_zones WHERE warehouse_id = ? LIMIT 1", [$warehouseId]);
                if ($zones) {
                    $db->insert('product_inventory', [
                        'product_id' => $productId,
                        'warehouse_id' => $warehouseId,
                        'zone_id' => $zones[0]['id'],
                        'quantity' => rand(50, 300),
                        'reserved_quantity' => rand(0, 20),
                        'damaged_quantity' => rand(0, 5)
                    ]);
                }
            }
        }
    }
    echo "✓ Inventory loaded<br>";
    
    // Insert Purchase Orders
    for ($i = 0; $i < 5; $i++) {
        $poNum = 'PO-' . str_pad(1000 + $i, 4, '0', STR_PAD_LEFT);
        $result = $db->fetchOne("SELECT id FROM purchase_orders WHERE po_number = ?", [$poNum]);
        if (!$result) {
            $poid = $db->insert('purchase_orders', [
                'po_number' => $poNum,
                'supplier_id' => $supplierIds[rand(0, count($supplierIds) - 1)],
                'warehouse_id' => $warehouseIds[rand(0, count($warehouseIds) - 1)],
                'status' => ['pending', 'received', 'received'][rand(0, 2)],
                'total_amount' => rand(100000, 500000),
                'tax_amount' => rand(10000, 50000),
                'discount_amount' => rand(0, 20000),
                'expected_delivery_date' => date('Y-m-d', strtotime('+30 days'))
            ]);
            
            // Add items
            for ($j = 0; $j < 3; $j++) {
                $db->insert('purchase_order_items', [
                    'po_id' => $poid,
                    'product_id' => $productIds[rand(0, count($productIds) - 1)],
                    'quantity_ordered' => rand(10, 100),
                    'quantity_received' => rand(5, 100),
                    'unit_price' => rand(500, 2000),
                    'total_price' => rand(5000, 200000)
                ]);
            }
        }
    }
    echo "✓ Purchase Orders loaded<br>";
    
    // Insert Sales Orders  
    for ($i = 0; $i < 8; $i++) {
        $soNum = 'SO-' . str_pad(5000 + $i, 4, '0', STR_PAD_LEFT);
        $result = $db->fetchOne("SELECT id FROM sales_orders WHERE order_number = ?", [$soNum]);
        if (!$result) {
            $soid = $db->insert('sales_orders', [
                'order_number' => $soNum,
                'warehouse_id' => $warehouseIds[rand(0, count($warehouseIds) - 1)],
                'status' => ['draft', 'confirmed', 'shipped', 'delivered'][rand(0, 3)],
                'total_amount' => rand(50000, 300000),
                'tax_amount' => rand(5000, 30000),
                'discount_amount' => rand(0, 15000),
                'order_date' => date('Y-m-d', strtotime('-30 days'))
            ]);
            
            // Add items
            for ($j = 0; $j < 4; $j++) {
                $db->insert('sales_order_items', [
                    'order_id' => $soid,
                    'product_id' => $productIds[rand(0, count($productIds) - 1)],
                    'warehouse_id' => $warehouseIds[rand(0, count($warehouseIds) - 1)],
                    'quantity_ordered' => rand(5, 50),
                    'quantity_shipped' => rand(0, 50),
                    'unit_price' => rand(1000, 4500),
                    'total_price' => rand(5000, 200000)
                ]);
            }
        }
    }
    echo "✓ Sales Orders loaded<br>";
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✓ Sample data successfully loaded!</h3>";
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Admin: <code>admin</code> / <code>admin123</code></li>";
    echo "<li>Manager: <code>manager</code> / <code>manager123</code></li>";
    echo "<li>Staff: <code>staff1</code> / <code>staff123</code></li>";
    echo "</ul>";
    echo "<p><a href='index.php?page=dashboard' class='btn btn-primary'>Go to Dashboard</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
