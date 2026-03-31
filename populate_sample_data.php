<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';

try {
    $db = Database::getInstance();
    
    echo "Starting to populate sample data...\n\n";
    
    // 1. Clear existing data (if needed)
    echo "Clearing existing sample data...\n";
    $tables = [
        'sales_order_items', 'purchase_order_items', 'stock_movements',
        'sales_orders', 'purchase_orders', 'product_inventory',
        'products', 'categories', 'suppliers', 'warehouses', 'warehouse_zones', 'users'
    ];
    
    foreach ($tables as $table) {
        $db->query("DELETE FROM $table WHERE 1=1");
    }
    
    // 2. Insert Users
    echo "Inserting users...\n";
    $users = [
        [
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_BCRYPT),
            'full_name' => 'Admin User',
            'email' => 'admin@pharmacy.com',
            'role' => 'admin',
            'status' => 'active'
        ],
        [
            'username' => 'manager',
            'password' => password_hash('manager123', PASSWORD_BCRYPT),
            'full_name' => 'John Manager',
            'email' => 'manager@pharmacy.com',
            'role' => 'manager',
            'status' => 'active'
        ],
        [
            'username' => 'staff1',
            'password' => password_hash('staff123', PASSWORD_BCRYPT),
            'full_name' => 'Jane Staff',
            'email' => 'staff1@pharmacy.com',
            'role' => 'staff',
            'status' => 'active'
        ],
        [
            'username' => 'staff2',
            'password' => password_hash('staff123', PASSWORD_BCRYPT),
            'full_name' => 'Mike Staff',
            'email' => 'staff2@pharmacy.com',
            'role' => 'staff',
            'status' => 'active'
        ],
        [
            'username' => 'viewer',
            'password' => password_hash('viewer123', PASSWORD_BCRYPT),
            'full_name' => 'View Only',
            'email' => 'viewer@pharmacy.com',
            'role' => 'viewer',
            'status' => 'active'
        ]
    ];
    
    foreach ($users as $user) {
        $db->insert('users', $user);
    }
    echo count($users) . " users inserted\n";
    
    // 3. Insert Categories
    echo "Inserting product categories...\n";
    $categories = [
        ['name' => 'Antibiotics', 'description' => 'Antibiotic medications'],
        ['name' => 'Pain Relief', 'description' => 'Painkillers and analgesics'],
        ['name' => 'Cold & Flu', 'description' => 'Cold and flu medications'],
        ['name' => 'Vitamins', 'description' => 'Vitamins and supplements'],
        ['name' => 'First Aid', 'description' => 'First aid supplies'],
        ['name' => 'Skincare', 'description' => 'Skincare products'],
        ['name' => 'Digestive', 'description' => 'Digestive health products']
    ];
    
    $categoryIds = [];
    foreach ($categories as $category) {
        $categoryIds[] = $db->insert('categories', $category);
    }
    echo count($categories) . " categories inserted\n";
    
    // 4. Insert Suppliers
    echo "Inserting suppliers...\n";
    $suppliers = [
        [
            'name' => 'Freetown Pharmaceutical',
            'contact_person' => 'Dr. Amara',
            'email' => 'contact@freetown-pharma.com',
            'phone' => '+232-76-123456',
            'address' => 'Freetown, Sierra Leone',
            'payment_terms' => 'Net 30'
        ],
        [
            'name' => 'West Africa Medical',
            'contact_person' => 'Ibrahim Hassan',
            'email' => 'sales@wamed.com',
            'phone' => '+232-88-654321',
            'address' => 'Bo, Sierra Leone',
            'payment_terms' => 'Net 15'
        ],
        [
            'name' => 'Global Health Suppliers',
            'contact_person' => 'Sarah Johnson',
            'email' => 'info@ghs.co.uk',
            'phone' => '+44-20-12345678',
            'address' => 'London, UK',
            'payment_terms' => 'Net 45'
        ],
        [
            'name' => 'Makeni Health Co',
            'contact_person' => 'Foday Ahmed',
            'email' => 'orders@makeníhealth.com',
            'phone' => '+232-77-987654',
            'address' => 'Makeni, Sierra Leone',
            'payment_terms' => 'Net 20'
        ]
    ];
    
    $supplierIds = [];
    foreach ($suppliers as $supplier) {
        $supplierIds[] = $db->insert('suppliers', $supplier);
    }
    echo count($suppliers) . " suppliers inserted\n";
    
    // 5. Insert Warehouses
    echo "Inserting warehouses...\n";
    $warehouses = [
        [
            'name' => 'Main Warehouse',
            'location' => 'Freetown Downtown',
            'capacity' => 10000,
            'status' => 'active'
        ],
        [
            'name' => 'Northern Branch',
            'location' => 'Makeni',
            'capacity' => 5000,
            'status' => 'active'
        ],
        [
            'name' => 'Southern Branch',
            'location' => 'Bo',
            'capacity' => 3000,
            'status' => 'active'
        ],
        [
            'name' => 'Cold Storage',
            'location' => 'Freetown',
            'capacity' => 1000,
            'status' => 'active'
        ]
    ];
    
    $warehouseIds = [];
    foreach ($warehouses as $warehouse) {
        $warehouseIds[] = $db->insert('warehouses', $warehouse);
    }
    echo count($warehouses) . " warehouses inserted\n";
    
    // 6. Insert Warehouse Zones
    echo "Inserting warehouse zones...\n";
    foreach ($warehouseIds as $warehouseId) {
        $zones = [
            ['warehouse_id' => $warehouseId, 'zone_code' => 'A1'],
            ['warehouse_id' => $warehouseId, 'zone_code' => 'A2'],
            ['warehouse_id' => $warehouseId, 'zone_code' => 'B1'],
            ['warehouse_id' => $warehouseId, 'zone_code' => 'B2']
        ];
        foreach ($zones as $zone) {
            $db->insert('warehouse_zones', $zone);
        }
    }
    echo "Warehouse zones inserted\n";
    
    // 7. Insert Products
    echo "Inserting products...\n";
    $products = [
        [
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500mg',
            'category_id' => $categoryIds[0],
            'description' => 'Broad-spectrum antibiotic',
            'selling_price' => 2500,
            'cost_price' => 1200,
            'wholesale_price' => 2000,
            'min_stock_level' => 100,
            'max_stock_level' => 500,
            'reorder_point' => 150,
            'unit' => 'piece',
            'status' => 'active'
        ],
        [
            'sku' => 'PARAC-500',
            'name' => 'Paracetamol 500mg',
            'category_id' => $categoryIds[1],
            'description' => 'Pain relief and fever reducer',
            'selling_price' => 1500,
            'cost_price' => 600,
            'wholesale_price' => 1200,
            'min_stock_level' => 200,
            'max_stock_level' => 800,
            'reorder_point' => 300,
            'unit' => 'piece',
            'status' => 'active'
        ],
        [
            'sku' => 'IBUPR-200',
            'name' => 'Ibuprofen 200mg',
            'category_id' => $categoryIds[1],
            'description' => 'Anti-inflammatory pain reliever',
            'selling_price' => 2000,
            'cost_price' => 850,
            'wholesale_price' => 1650,
            'min_stock_level' => 100,
            'max_stock_level' => 400,
            'reorder_point' => 120,
            'unit' => 'piece',
            'status' => 'active'
        ],
        [
            'sku' => 'VITC-1000',
            'name' => 'Vitamin C 1000mg',
            'category_id' => $categoryIds[3],
            'description' => 'Immune system booster',
            'selling_price' => 3000,
            'cost_price' => 1400,
            'wholesale_price' => 2500,
            'min_stock_level' => 150,
            'max_stock_level' => 600,
            'reorder_point' => 200,
            'unit' => 'piece',
            'status' => 'active'
        ],
        [
            'sku' => 'COFF-SYP',
            'name' => 'Cough Syrup 100ml',
            'category_id' => $categoryIds[2],
            'description' => 'Effective cough suppressant',
            'selling_price' => 2800,
            'cost_price' => 1200,
            'wholesale_price' => 2300,
            'min_stock_level' => 80,
            'max_stock_level' => 300,
            'reorder_point' => 100,
            'unit' => 'bottle',
            'status' => 'active'
        ],
        [
            'sku' => 'BAND-AIDE',
            'name' => 'Bandage Pack',
            'category_id' => $categoryIds[4],
            'description' => 'Sterile adhesive bandages',
            'selling_price' => 1000,
            'cost_price' => 400,
            'wholesale_price' => 800,
            'min_stock_level' => 100,
            'max_stock_level' => 500,
            'reorder_point' => 150,
            'unit' => 'pack',
            'status' => 'active'
        ],
        [
            'sku' => 'ALOE-GEL',
            'name' => 'Aloe Vera Gel 200g',
            'category_id' => $categoryIds[5],
            'description' => 'Natural skin care gel',
            'selling_price' => 4500,
            'cost_price' => 2000,
            'wholesale_price' => 3800,
            'min_stock_level' => 50,
            'max_stock_level' => 200,
            'reorder_point' => 80,
            'unit' => 'tube',
            'status' => 'active'
        ],
        [
            'sku' => 'ACID-50',
            'name' => 'Antacid Tablets',
            'category_id' => $categoryIds[6],
            'description' => 'Relief from acid reflux',
            'selling_price' => 1800,
            'cost_price' => 700,
            'wholesale_price' => 1400,
            'min_stock_level' => 120,
            'max_stock_level' => 450,
            'reorder_point' => 150,
            'unit' => 'piece',
            'status' => 'active'
        ]
    ];
    
    $productIds = [];
    foreach ($products as $product) {
        $productIds[] = $db->insert('products', $product);
    }
    echo count($products) . " products inserted\n";
    
    // 8. Insert Product Inventory
    echo "Inserting product inventory...\n";
    $inventoryCount = 0;
    foreach ($productIds as $index => $productId) {
        for ($i = 0; $i < count($warehouseIds); $i++) {
            $quantity = rand(50, 300);
            $zones = $db->fetchAll("SELECT id FROM warehouse_zones WHERE warehouse_id = ? LIMIT 2", [$warehouseIds[$i]]);
            
            if (!empty($zones)) {
                $zoneId = $zones[0]['id'];
                $db->insert('product_inventory', [
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseIds[$i],
                    'zone_id' => $zoneId,
                    'quantity' => $quantity,
                    'reserved_quantity' => rand(0, 20),
                    'damaged_quantity' => rand(0, 5)
                ]);
                $inventoryCount++;
            }
        }
    }
    echo $inventoryCount . " inventory records inserted\n";
    
    // 9. Insert Purchase Orders
    echo "Inserting purchase orders...\n";
    $poCount = 0;
    for ($i = 0; $i < 8; $i++) {
        $supplierId = $supplierIds[rand(0, count($supplierIds) - 1)];
        $warehouseId = $warehouseIds[rand(0, count($warehouseIds) - 1)];
        $status = ['pending', 'received', 'received', 'received'][rand(0, 3)];
        
        $poid = $db->insert('purchase_orders', [
            'po_number' => 'PO-' . str_pad($i + 1000, 4, '0', STR_PAD_LEFT),
            'supplier_id' => $supplierId,
            'warehouse_id' => $warehouseId,
            'status' => $status,
            'total_amount' => rand(100000, 500000),
            'tax_amount' => rand(10000, 50000),
            'discount_amount' => rand(0, 20000),
            'expected_delivery_date' => date('Y-m-d', strtotime('+' . rand(5, 30) . ' days')),
            'actual_delivery_date' => $status === 'received' ? date('Y-m-d', strtotime('-' . rand(1, 10) . ' days')) : null,
            'notes' => 'Sample PO #' . ($i + 1),
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 60) . ' days'))
        ]);
        
        // Add items to PO
        for ($j = 0; $j < rand(2, 4); $j++) {
            $productId = $productIds[rand(0, count($productIds) - 1)];
            $quantity = rand(10, 100);
            $unitPrice = rand(500, 2000);
            $product = $db->fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
            
            $db->insert('purchase_order_items', [
                'po_id' => $poid,
                'product_id' => $productId,
                'quantity_ordered' => $quantity,
                'quantity_received' => $status === 'received' ? $quantity : 0,
                'unit_price' => $unitPrice,
                'total_price' => $quantity * $unitPrice,
                'notes' => 'Sample item'
            ]);
        }
        $poCount++;
    }
    echo $poCount . " purchase orders inserted\n";
    
    // 10. Insert Sales Orders
    echo "Inserting sales orders...\n";
    $soCount = 0;
    for ($i = 0; $i < 12; $i++) {
        $warehouseId = $warehouseIds[rand(0, count($warehouseIds) - 1)];
        $status = ['pending', 'confirmed', 'shipped', 'delivered', 'delivered'][rand(0, 4)];
        
        $soid = $db->insert('sales_orders', [
            'so_number' => 'SO-' . str_pad($i + 5000, 4, '0', STR_PAD_LEFT),
            'customer_id' => null,
            'warehouse_id' => $warehouseId,
            'status' => $status,
            'total_amount' => rand(50000, 300000),
            'tax_amount' => rand(5000, 30000),
            'discount_amount' => rand(0, 15000),
            'order_date' => date('Y-m-d', strtotime('-' . rand(1, 45) . ' days')),
            'delivery_date' => $status === 'delivered' ? date('Y-m-d', strtotime('-' . rand(1, 30) . ' days')) : null,
            'notes' => 'Sample sales order #' . ($i + 1),
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 45) . ' days'))
        ]);
        
        // Add items to SO
        for ($j = 0; $j < rand(2, 5); $j++) {
            $productId = $productIds[rand(0, count($productIds) - 1)];
            $quantity = rand(5, 50);
            $unitPrice = $db->fetchOne("SELECT selling_price FROM products WHERE id = ?", [$productId])['selling_price'];
            
            $db->insert('sales_order_items', [
                'order_id' => $soid,
                'product_id' => $productId,
                'quantity_ordered' => $quantity,
                'quantity_shipped' => $status === 'delivered' ? $quantity : ($status === 'shipped' ? $quantity : 0),
                'unit_price' => $unitPrice,
                'total_price' => $quantity * $unitPrice,
                'notes' => 'Sample item'
            ]);
        }
        $soCount++;
    }
    echo $soCount . " sales orders inserted\n";
    
    // 11. Insert Stock Movements
    echo "Inserting stock movements...\n";
    $movementCount = 0;
    for ($i = 0; $i < 20; $i++) {
        $productId = $productIds[rand(0, count($productIds) - 1)];
        $warehouseId = $warehouseIds[rand(0, count($warehouseIds) - 1)];
        $movementType = ['inbound', 'outbound', 'transfer', 'adjustment'][rand(0, 3)];
        
        $db->insert('stock_movements', [
            'product_id' => $productId,
            'from_warehouse_id' => $movementType === 'transfer' ? $warehouseId : null,
            'to_warehouse_id' => $movementType === 'transfer' ? $warehouseIds[rand(0, count($warehouseIds) - 1)] : $warehouseId,
            'quantity' => rand(10, 100),
            'movement_type' => $movementType,
            'reference_id' => rand(1000, 9999),
            'reference_type' => ['po', 'so', 'manual'][rand(0, 2)],
            'reason' => 'Sample movement',
            'performed_by' => 1,
            'movement_date' => date('Y-m-d H:i:s', strtotime('-' . rand(1, 60) . ' days'))
        ]);
        $movementCount++;
    }
    echo $movementCount . " stock movements inserted\n";
    
    echo "\n✓ Sample data successfully populated!\n";
    echo "\nLogin Credentials:\n";
    echo "Admin: admin / admin123\n";
    echo "Manager: manager / manager123\n";
    echo "Staff: staff1 / staff123\n";
    echo "Viewer: viewer / viewer123\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
