<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';

// Initialize database connection
try {
    Database::getInstance();
} catch (Exception $e) {
    error_log('Application bootstrap DB error: ' . $e->getMessage());
    http_response_code(500);
    exit('Service temporarily unavailable.');
}

function shouldRunStartupMigrations() {
    $value = strtolower(trim((string)APP_AUTO_MIGRATE));
    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

// Lightweight schema migration for existing installs.
function ensurePurchaseOrderPaymentStatusField() {
    $db = Database::getInstance();

    $columnExists = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'purchase_orders'
           AND COLUMN_NAME = 'payment_status'"
    )['c'] ?? 0);

    if ($columnExists === 0) {
        $db->query(
            "ALTER TABLE purchase_orders
             ADD COLUMN payment_status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending' AFTER status"
        );
    }
}

if (shouldRunStartupMigrations()) {
    ensurePurchaseOrderPaymentStatusField();
}

function ensureOrderWhtAmountFields() {
    $db = Database::getInstance();

    $targets = [
        'purchase_orders',
        'sales_orders'
    ];

    foreach ($targets as $tableName) {
        $columnExists = (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = 'wht_amount'",
            [$tableName]
        )['c'] ?? 0);

        if ($columnExists === 0) {
            $db->query(
                "ALTER TABLE {$tableName}
                 ADD COLUMN wht_amount DECIMAL(10,2) DEFAULT 0 AFTER tax_amount"
            );
        }
    }
}

if (shouldRunStartupMigrations()) {
    ensureOrderWhtAmountFields();
}

function ensureProductTypeSchema() {
    $db = Database::getInstance();

    $tableExists = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'product_types'"
    )['c'] ?? 0);

    if ($tableExists === 0) {
        $db->query(
            "CREATE TABLE product_types (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) UNIQUE NOT NULL,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    $columnExists = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'products'
           AND COLUMN_NAME = 'product_type_id'"
    )['c'] ?? 0);

    if ($columnExists === 0) {
        $db->query("ALTER TABLE products ADD COLUMN product_type_id INT NULL AFTER category_id");
        $db->query("ALTER TABLE products ADD INDEX idx_products_product_type_id (product_type_id)");
    }

    // Ensure a default type exists and backfill legacy products with null type.
    $defaultType = $db->fetchOne("SELECT id FROM product_types WHERE LOWER(name) = 'general' LIMIT 1");
    if (!$defaultType) {
        $defaultTypeId = $db->insert('product_types', [
            'name' => 'General',
            'description' => 'Default product type for legacy and uncategorized items'
        ]);
    } else {
        $defaultTypeId = (int)$defaultType['id'];
    }

    $db->query(
        "UPDATE products
         SET product_type_id = ?
         WHERE product_type_id IS NULL",
        [$defaultTypeId]
    );
}

/**
 * Ensure product_deletion_log table exists for reconciliation tracking
 */
function ensureProductDeletionLogSchema() {
    $db = Database::getInstance();

    $tableExists = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'product_deletion_log'"
    )['c'] ?? 0);

    if ($tableExists === 0) {
        $db->query(
            "CREATE TABLE product_deletion_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                sku VARCHAR(50) NOT NULL,
                product_name VARCHAR(255) NOT NULL,
                category_id INT,
                category_name VARCHAR(100),
                product_type_id INT,
                product_type_name VARCHAR(100),
                cost_price DECIMAL(10,2),
                selling_price DECIMAL(10,2),
                wholesale_price DECIMAL(10,2),
                total_quantity_deducted INT DEFAULT 0,
                total_cost_value DECIMAL(12,2) DEFAULT 0.00,
                total_selling_value DECIMAL(12,2) DEFAULT 0.00,
                total_wholesale_value DECIMAL(12,2) DEFAULT 0.00,
                inventory_breakdown JSON,
                deleted_by INT NOT NULL,
                deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                reason TEXT,
                reconciliation_status ENUM('pending', 'verified', 'archived') DEFAULT 'pending',
                reconciliation_verified_by INT,
                reconciliation_verified_at TIMESTAMP NULL,
                notes TEXT,
                FOREIGN KEY (deleted_by) REFERENCES users(id),
                FOREIGN KEY (reconciliation_verified_by) REFERENCES users(id),
                INDEX idx_product_id (product_id),
                INDEX idx_sku (sku),
                INDEX idx_deleted_at (deleted_at),
                INDEX idx_reconciliation_status (reconciliation_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

ensureProductTypeSchema();
ensureProductDeletionLogSchema();

$auth = new Auth();

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle product delete action (GET request)
if ($page === 'products' && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    require_once 'classes/Product.php';
    $product = new Product();
    if (!$auth->hasPermission('manage_inventory')) {
        header('Location: index.php?page=products&error=You do not have permission to delete products');
        exit;
    }
    try {
        $product->delete((int)$_GET['id']);
        header('Location: index.php?page=products&success=Product deleted successfully');
        exit;
    } catch (Exception $e) {
        header('Location: index.php?page=products&error=Failed to delete product: ' . urlencode($e->getMessage()));
        exit;
    }
}

// Handle product export action (GET request)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    require_once 'classes/Product.php';
    $product = new Product();
    
    $filters = [
        'search' => $_GET['search'] ?? '',
        'category_id' => $_GET['category_id'] ?? '',
        'product_type_id' => $_GET['product_type_id'] ?? '',
        'status' => $_GET['status'] ?? ''
    ];
    
    $products = $product->getAll($filters);
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="products_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['SKU', 'Product Name', 'Category', 'Product Type', 'Stock', 'Cost Price (SLL)', 'Selling Price (SLL)', 'Status']);
    
    foreach ($products as $prod) {
        fputcsv($output, [
            $prod['sku'],
            $prod['name'],
            $prod['category_name'] ?? 'N/A',
            $prod['product_type_name'] ?? 'N/A',
            $prod['total_quantity'],
            $prod['cost_price'],
            $prod['selling_price'],
            $prod['status']
        ]);
    }
    
    fclose($output);
    exit;
}

// Handle yearly summary export action (GET request)
if ($page === 'reports' && isset($_GET['tab']) && $_GET['tab'] === 'yearly_summary' && isset($_GET['export_yearly']) && $_GET['export_yearly'] === 'csv') {
    require_once 'classes/Report.php';
    $report = new Report();

    $selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $summary = $report->getYearlySummary($selectedYear);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="yearly_summary_' . $selectedYear . '.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Year', 'Profit (SLL)', 'Loss (SLL)', 'Quantity Sold', 'Quantity Purchased', 'Quantity Expired']);
    fputcsv($output, [
        $summary['year'],
        $summary['profit'],
        $summary['loss'],
        $summary['quantity_sold'],
        $summary['quantity_purchased'],
        $summary['quantity_expired']
    ]);

    fclose($output);
    exit;
}

// Handle API requests for deletion details
if (isset($_GET['api']) && $_GET['api'] === 'true' && isset($_GET['action']) && $_GET['action'] === 'get_deletion_details') {
    $db = Database::getInstance();
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        $logId = (int)($_GET['id'] ?? 0);
        if ($logId <= 0) {
            throw new Exception('Invalid log ID');
        }
        
        $log = $db->fetchOne("SELECT * FROM product_deletion_log WHERE id = ?", [$logId]);
        if (!$log) {
            throw new Exception('Deletion record not found');
        }
        
        // Parse inventory breakdown from JSON
        $inventory = json_decode($log['inventory_breakdown'] ?? '[]', true) ?? [];
        
        // Get deleted by username
        $deletedByUser = $db->fetchOne("SELECT username FROM users WHERE id = ?", [$log['deleted_by']]);
        
        echo json_encode([
            'success' => true,
            'log' => $log,
            'inventory' => $inventory,
            'deleted_by_user' => $deletedByUser['username'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Include required classes based on page
switch ($page) {
    case 'dashboard':
        require_once 'classes/Report.php';
        $report = new Report();
        break;
    case 'products':
    case 'product_categories':
    case 'product_types':
    case 'category_bulk_upload':
    case 'product_add':
    case 'product_edit':
    case 'product_bulk_upload':
    case 'inventory_adjustments':
        require_once 'classes/Product.php';
        $product = new Product();
        break;
    case 'purchase_orders':
    case 'purchase_order_add':
    case 'purchase_order_view':
    case 'purchase_order_receipt':
        require_once 'classes/PurchaseOrder.php';
        $purchaseOrder = new PurchaseOrder();
        break;
    case 'sales_orders':
    case 'sales_order_add':
    case 'sales_order_view':
    case 'sales_payment_receipt':
    case 'sales_delivery_note':
    case 'sales_invoice':
        require_once 'classes/SalesOrder.php';
        $salesOrder = new SalesOrder();
        break;
    case 'reports':
        require_once 'classes/Report.php';
        require_once 'classes/Product.php';
        $report = new Report();
        $product = new Product();
        break;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handlePostRequest($page);
}

/**
 * Return all active users (admins always included) who hold at least one of the
 * given permission names.  $permissions may be a string or an array of strings.
 */
function getEmailRecipientsForPermission($db, $permissions) {
    if (is_string($permissions)) {
        $permissions = [$permissions];
    }

    // Admins are always notified
    $recipients = $db->fetchAll(
        "SELECT id, username, email FROM users
         WHERE role = 'admin' AND status = 'active'
           AND email IS NOT NULL AND email != ''"
    );
    $seen = [];
    foreach ($recipients as $r) { $seen[$r['id']] = true; }

    // Add non-admin users that hold any of the given permissions
    foreach ($permissions as $perm) {
        $users = $db->fetchAll(
            "SELECT DISTINCT u.id, u.username, u.email
             FROM users u
             JOIN user_permissions up ON u.id = up.user_id
             JOIN permissions p       ON up.permission_id = p.id
             WHERE p.name = ?
               AND u.role != 'admin'
               AND u.status = 'active'
               AND u.email IS NOT NULL AND u.email != ''",
            [$perm]
        );
        foreach ($users as $u) {
            if (!isset($seen[$u['id']])) {
                $seen[$u['id']] = true;
                $recipients[] = $u;
            }
        }
    }

    return $recipients;
}

/**
 * Send order notification emails to relevant users.
 */
function sendOrderNotifications($db, $permissions, $orderType, $orderNumber, $action, $details, $actorName) {
    try {
        require_once 'classes/Email.php';
        $emailer    = new Email();
        $recipients = getEmailRecipientsForPermission($db, $permissions);
        foreach ($recipients as $user) {
            if (!empty($user['email'])) {
                $emailer->sendOrderNotification(
                    $user['email'],
                    $user['username'],
                    $orderType,
                    $orderNumber,
                    $action,
                    $details,
                    $actorName
                );
            }
        }
    } catch (\Exception $e) {
        // Non-critical — log silently so the main action still succeeds
        error_log('sendOrderNotifications error: ' . $e->getMessage());
    }
}

function handlePostRequest($page) {
    global $auth, $product, $purchaseOrder, $salesOrder;

    if (in_array($page, ['products', 'product_add', 'product_edit', 'product_types'], true)) {
        ensureProductTypeSchema();
    }

    try {
        // Validate sales_invoice page access
        if ($page === 'sales_invoice') {
            require_once 'classes/SalesOrder.php';
            $tempSalesOrder = new SalesOrder();
            $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
            if ($orderId <= 0) {
                header('Location: index.php?page=sales_orders&error=Invalid sales order for invoice');
                exit;
            }
    
            $order = $tempSalesOrder->getById($orderId);
            if (!$order) {
                header('Location: index.php?page=sales_orders&error=Sales order not found');
                exit;
            }
    
            if (!in_array(($order['status'] ?? ''), ['draft', 'confirmed', 'approved', 'shipped', 'delivered'], true)) {
                header('Location: index.php?page=sales_order_view&id=' . $orderId . '&error=Invoice is available only for draft, confirmed, approved, shipped, or delivered sales orders');
                exit;
            }
        }

        // Include required classes based on page
        switch ($page) {
            case 'products':
                if (!$auth->hasPermission('manage_inventory')) {
                    throw new Exception('Permission denied');
                }

                $action = $_POST['action'] ?? '';
                if ($action === 'bulk_delete_product') {
                    $selectedIds = $_POST['selected_ids'] ?? [];
                    if (!is_array($selectedIds) || empty($selectedIds)) {
                        throw new Exception('Please select at least one product to delete');
                    }

                    $deletedCount = 0;
                    $blockedCount = 0;

                    foreach ($selectedIds as $rawId) {
                        $productId = (int)$rawId;
                        if ($productId <= 0) {
                            continue;
                        }

                        try {
                            $product->delete($productId);
                            $deletedCount++;
                        } catch (Exception $e) {
                            $blockedCount++;
                        }
                    }

                    if ($deletedCount === 0) {
                        throw new Exception('No selected products could be deleted');
                    }

                    $message = $deletedCount . ' product' . ($deletedCount === 1 ? '' : 's') . ' deleted successfully';
                    if ($blockedCount > 0) {
                        $message .= ' (' . $blockedCount . ' skipped)';
                    }
                    header('Location: index.php?page=products&success=' . urlencode($message));
                    exit;
                }
                break;

            case 'product_add':
                if (!$auth->hasPermission('manage_inventory')) {
                    throw new Exception('Permission denied');
                }

                $productTypeId = (int)($_POST['product_type_id'] ?? 0);
                if ($productTypeId <= 0) {
                    throw new Exception('Product type is required');
                }
                $db = Database::getInstance();
                $productTypeExists = $db->fetchOne('SELECT id FROM product_types WHERE id = ?', [$productTypeId]);
                if (!$productTypeExists) {
                    throw new Exception('Selected product type does not exist');
                }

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
                    'product_type_id' => $productTypeId,
                    'barcode' => $barcode,
                    'rfid_tag' => $rfid_tag,
                    'unit' => $_POST['unit'],
                    'min_stock_level' => $_POST['min_stock_level'] ?? 0,
                    'max_stock_level' => $_POST['max_stock_level'] ?? 0,
                    'reorder_point' => $_POST['reorder_point'] ?? 0,
                    'selling_price' => $_POST['selling_price'],
                    'cost_price' => $_POST['cost_price'],
                    'wholesale_price' => $wholesale_price,
                    'weight' => $weight,
                    'dimensions' => $dimensions,
                    'batch_number' => $batch_number,
                    'expiry_date' => $expiry_date,
                    'status' => 'active'
                ];

                $product->create($data);
                header('Location: index.php?page=products&success=Product added successfully');
                exit;

            case 'product_edit':
                if (!$auth->hasPermission('manage_inventory')) {
                    throw new Exception('Permission denied');
                }

                $action = $_POST['action'] ?? '';
                $productId = (int)($_POST['product_id'] ?? 0);

                if ($action === 'delete_product') {
                    $product->delete($productId);
                    header('Location: index.php?page=products&success=Product deleted successfully');
                    exit;
                } elseif ($action === 'update_product') {
                    $productTypeId = (int)($_POST['product_type_id'] ?? 0);
                    if ($productTypeId <= 0) {
                        throw new Exception('Product type is required');
                    }
                    $db = Database::getInstance();
                    $productTypeExists = $db->fetchOne('SELECT id FROM product_types WHERE id = ?', [$productTypeId]);
                    if (!$productTypeExists) {
                        throw new Exception('Selected product type does not exist');
                    }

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
                        'product_type_id' => $productTypeId,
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

                    $product->update($productId, $data);
                    header('Location: index.php?page=product_edit&id=' . $productId . '&success=Product updated successfully');
                    exit;
                }
                break;

            case 'inventory_adjustments':
                if (!$auth->hasPermission('manage_inventory')) {
                    throw new Exception('Permission denied');
                }

                $productId = (int)($_POST['product_id'] ?? 0);
                $warehouseId = (int)($_POST['warehouse_id'] ?? 0);
                $newQuantity = isset($_POST['new_quantity']) ? (int)$_POST['new_quantity'] : null;
                $reason = trim($_POST['reason'] ?? '');

                if ($productId <= 0) {
                    throw new Exception('Please select a product');
                }

                if ($warehouseId <= 0) {
                    throw new Exception('Please select a store');
                }

                if ($newQuantity === null || $newQuantity < 0) {
                    throw new Exception('Please enter a valid stock quantity');
                }

                if ($reason === '') {
                    throw new Exception('Please provide a reason for the adjustment');
                }

                $adjusted = $product->adjustInventory($productId, $warehouseId, $newQuantity, $reason);

                $message = $adjusted ? 'Inventory adjusted successfully' : 'No stock change was required';
                header('Location: index.php?page=inventory_adjustments&product_id=' . $productId . '&warehouse_id=' . $warehouseId . '&success=' . urlencode($message));
                exit;

            case 'purchase_order_add':
                if (!$auth->hasPermission('manage_orders')) {
                    throw new Exception('Permission denied');
                }

                // Normalize optional totals and ensure at least one item was submitted.
                $tax_amount = !empty($_POST['tax_amount']) ? $_POST['tax_amount'] : 0;
                $wht_amount = !empty($_POST['wht_amount']) ? $_POST['wht_amount'] : 0;
                $discount_amount = !empty($_POST['discount_amount']) ? $_POST['discount_amount'] : 0;

                if (empty($_POST['items'])) {
                    throw new Exception('Purchase order must have at least one item');
                }

                $items = json_decode($_POST['items'], true);
                if (!is_array($items) || count($items) === 0) {
                    throw new Exception('Invalid purchase order items payload');
                }

                $orderId = $purchaseOrder->create([
                    'supplier_id' => $_POST['supplier_id'],
                    'warehouse_id' => $_POST['warehouse_id'],
                    'expected_delivery_date' => $_POST['expected_delivery_date'],
                    'notes' => $_POST['notes'] ?? '',
                    'tax_amount' => $tax_amount,
                    'wht_amount' => $wht_amount,
                    'discount_amount' => $discount_amount
                ]);

                foreach ($items as $item) {
                    $productId = isset($item['product_id']) ? (int)$item['product_id'] : 0;
                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                    $unitPrice = isset($item['unit_price']) ? (float)$item['unit_price'] : 0;

                    if ($productId <= 0 || $quantity <= 0 || $unitPrice < 0) {
                        throw new Exception('One or more purchase order items are invalid');
                    }

                    $purchaseOrder->addItem($orderId, [
                        'product_id' => $productId,
                        'quantity_ordered' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $quantity * $unitPrice
                    ]);
                }

                header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&success=Purchase order created');
                exit;

            case 'sales_order_add':
                if (!$auth->hasPermission('manage_orders')) {
                    throw new Exception('Permission denied');
                }

                // Normalize empty strings to NULL for optional fields
                $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
                $tax_amount = !empty($_POST['tax_amount']) ? $_POST['tax_amount'] : 0;
                $wht_amount = !empty($_POST['wht_amount']) ? $_POST['wht_amount'] : 0;
                $discount_amount = !empty($_POST['discount_amount']) ? $_POST['discount_amount'] : 0;

                // Validate items exist
                if (empty($_POST['items'])) {
                    throw new Exception('Sales order must have at least one item');
                }

                $items = json_decode($_POST['items'], true);
                if (!is_array($items) || count($items) === 0) {
                    throw new Exception('Invalid sales order items payload');
                }

                $db = Database::getInstance();
                $warehouseId = (int)($_POST['warehouse_id'] ?? 0);

                if ($warehouseId <= 0) {
                    throw new Exception('Please select a store');
                }

                foreach ($items as $item) {
                    $productId = isset($item['product_id']) ? (int)$item['product_id'] : 0;
                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;

                    if ($productId <= 0 || $quantity <= 0) {
                        throw new Exception('One or more sales order items are invalid');
                    }

                    $inventory = $db->fetchOne(
                        "SELECT COALESCE(SUM(quantity - reserved_quantity), 0) as available
                         FROM product_inventory
                         WHERE product_id = ? AND warehouse_id = ?",
                        [$productId, $warehouseId]
                    );

                    $availableStock = (int)($inventory['available'] ?? 0);
                    if ($availableStock < $quantity) {
                        $productRow = $db->fetchOne(
                            'SELECT name, sku FROM products WHERE id = ?',
                            [$productId]
                        );

                        $productLabel = trim((string)($productRow['name'] ?? 'Selected product'));
                        if (!empty($productRow['sku'])) {
                            $productLabel .= ' (' . $productRow['sku'] . ')';
                        }

                        throw new Exception(
                            'Yo don not have enough stock for this order, please update your stock and try again. '
                            . $productLabel . ' has only ' . $availableStock . ' unit(s) available, but ' . $quantity . ' unit(s) were requested.'
                        );
                    }
                }

                $orderId = $salesOrder->create([
                    'customer_id' => $customer_id,
                    'warehouse_id' => $warehouseId,
                    'order_date' => $_POST['order_date'],
                    'notes' => $_POST['notes'] ?? '',
                    'tax_amount' => $tax_amount,
                    'wht_amount' => $wht_amount,
                    'discount_amount' => $discount_amount
                ]);

                // Process order items
                foreach ($items as $item) {
                    $productId = isset($item['product_id']) ? (int)$item['product_id'] : 0;
                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                    $unitPrice = isset($item['unit_price']) ? (float)$item['unit_price'] : 0;

                    if ($productId <= 0 || $quantity <= 0 || $unitPrice < 0) {
                        throw new Exception('One or more sales order items are invalid');
                    }

                    $salesOrder->addItem($orderId, [
                        'product_id' => $productId,
                        'warehouse_id' => $warehouseId,
                        'quantity_ordered' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $quantity * $unitPrice
                    ]);
                }

                $createdOrder = Database::getInstance()->fetchOne('SELECT status FROM sales_orders WHERE id = ?', [$orderId]);
                if (($createdOrder['status'] ?? 'draft') === 'draft') {
                    header('Location: index.php?page=sales_invoice&id=' . $orderId . '&success=Sales order created and invoice generated');
                    exit;
                }

                header('Location: index.php?page=sales_order_view&id=' . $orderId . '&success=Sales order created');
                exit;

            case 'sales_order_view':
                if (!$auth->hasPermission('manage_orders')) {
                    throw new Exception('Permission denied');
                }

                $action = $_POST['action'] ?? '';
                $orderId = (int)($_POST['order_id'] ?? 0);

                if ($action === 'update_sales_order_status') {
                    $status = $_POST['status'] ?? '';
                    $validStatuses = ['draft', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
                    
                    if (!in_array($status, $validStatuses)) {
                        throw new Exception('Invalid status');
                    }

                    $db = Database::getInstance();

                    if ($status === 'shipped') {
                        $shippingTotals = $db->fetchOne(
                            'SELECT COALESCE(SUM(quantity_shipped), 0) AS total_shipped FROM sales_order_items WHERE order_id = ?',
                            [$orderId]
                        );

                        if ((int)($shippingTotals['total_shipped'] ?? 0) <= 0) {
                            header('Location: index.php?page=sales_order_view&id=' . $orderId . '&error=' . urlencode('you cannot ship 0 goods, please enter qty greater than 0'));
                            exit;
                        }
                    }

                    $db->update('sales_orders', ['status' => $status], 'id = ?', [$orderId]);

                    // Email notification
                    $soForEmail = $db->fetchOne(
                        "SELECT so.order_number, COALESCE(c.name, 'Walk-in Customer') AS customer_name, so.total_amount
                         FROM sales_orders so
                         LEFT JOIN customers c ON so.customer_id = c.id
                         WHERE so.id = ?",
                        [$orderId]
                    );
                    if ($soForEmail) {
                        $notifyPerms = in_array($status, ['shipped', 'delivered'], true)
                            ? ['manage_orders', 'manage_inventory']
                            : ['manage_orders'];
                        sendOrderNotifications($db, $notifyPerms, 'sales', $soForEmail['order_number'], $status, [
                            'Customer'     => $soForEmail['customer_name'],
                            'Total Amount' => 'SLL ' . number_format((float)($soForEmail['total_amount'] ?? 0), 0),
                            'New Status'   => ucfirst($status),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    if ($status === 'shipped') {
                        header('Location: index.php?page=sales_delivery_note&id=' . $orderId . '&success=Order marked as shipped and delivery note generated');
                        exit;
                    }

                    if ($status === 'draft') {
                        header('Location: index.php?page=sales_invoice&id=' . $orderId . '&success=Order returned to draft and invoice generated');
                        exit;
                    }

                    header('Location: index.php?page=sales_order_view&id=' . $orderId . '&success=Order status updated to ' . ucfirst($status));
                    exit;
                } elseif ($action === 'update_sales_shipped_quantities') {
                    if ($orderId <= 0) {
                        throw new Exception('Invalid sales order selected');
                    }

                    $db = Database::getInstance();
                    $order = $db->fetchOne('SELECT status FROM sales_orders WHERE id = ?', [$orderId]);

                    if (!$order) {
                        throw new Exception('Sales order not found');
                    }

                    if (($order['status'] ?? '') !== 'processing') {
                        throw new Exception('Shipped quantities can only be updated when order status is processing');
                    }

                    $shippedPayload = $_POST['quantity_shipped'] ?? [];
                    if (!is_array($shippedPayload)) {
                        throw new Exception('Invalid shipped quantities payload');
                    }

                    $items = $db->fetchAll(
                        'SELECT id, product_id, warehouse_id, quantity_ordered, quantity_shipped FROM sales_order_items WHERE order_id = ?',
                        [$orderId]
                    );

                    $db->beginTransaction();

                    foreach ($items as $item) {
                        $itemId = (int)$item['id'];
                        $productId = (int)($item['product_id'] ?? 0);
                        $warehouseId = (int)($item['warehouse_id'] ?? 0);
                        $orderedQty = (int)($item['quantity_ordered'] ?? 0);
                        $oldShippedQty = (int)($item['quantity_shipped'] ?? 0);
                        $inputQty = isset($shippedPayload[$itemId]) ? (int)$shippedPayload[$itemId] : 0;

                        if ($inputQty < 0) {
                            $inputQty = 0;
                        }
                        if ($inputQty > $orderedQty) {
                            $inputQty = $orderedQty;
                        }

                        $deltaShipped = $inputQty - $oldShippedQty;

                        if ($deltaShipped !== 0) {
                            if ($productId <= 0 || $warehouseId <= 0) {
                                throw new Exception('Invalid product/warehouse mapping in sales order items');
                            }

                            $inventory = $db->fetchOne(
                                'SELECT id, quantity, reserved_quantity FROM product_inventory WHERE product_id = ? AND warehouse_id = ?',
                                [$productId, $warehouseId]
                            );

                            if (!$inventory) {
                                throw new Exception('Inventory record missing for shipped quantity update');
                            }

                            $currentQty = (int)($inventory['quantity'] ?? 0);
                            $currentReserved = (int)($inventory['reserved_quantity'] ?? 0);

                            $newQty = $currentQty - $deltaShipped;
                            $newReserved = $currentReserved - $deltaShipped;

                            if ($newQty < 0) {
                                throw new Exception('Inventory cannot be negative while applying shipped quantity update');
                            }
                            if ($newReserved < 0) {
                                throw new Exception('Reserved inventory cannot be negative while applying shipped quantity update');
                            }

                            $db->update(
                                'product_inventory',
                                [
                                    'quantity' => $newQty,
                                    'reserved_quantity' => $newReserved
                                ],
                                'id = ?',
                                [(int)$inventory['id']]
                            );

                            $db->insert('stock_movements', [
                                'product_id' => $productId,
                                'from_warehouse_id' => $deltaShipped > 0 ? $warehouseId : null,
                                'to_warehouse_id' => $deltaShipped < 0 ? $warehouseId : null,
                                'movement_type' => $deltaShipped > 0 ? 'sale' : 'adjustment',
                                'quantity' => abs($deltaShipped),
                                'reference_id' => $orderId,
                                'reference_type' => 'sales_order',
                                'reason' => 'SO shipped quantity update',
                                'performed_by' => $_SESSION['user_id']
                            ]);
                        }

                        $db->update(
                            'sales_order_items',
                            [
                                'quantity_shipped' => $inputQty,
                                'shipped_date' => $inputQty > 0 ? date('Y-m-d') : null
                            ],
                            'id = ?',
                            [$itemId]
                        );
                    }

                    $progress = $db->fetchOne(
                        "SELECT
                            COUNT(*) AS total_items,
                            SUM(CASE WHEN quantity_shipped >= quantity_ordered THEN 1 ELSE 0 END) AS fully_shipped_items
                         FROM sales_order_items
                         WHERE order_id = ?",
                        [$orderId]
                    );

                    $totalItems = (int)($progress['total_items'] ?? 0);
                    $fullyShippedItems = (int)($progress['fully_shipped_items'] ?? 0);
                    $newStatus = ($totalItems > 0 && $fullyShippedItems === $totalItems) ? 'shipped' : 'processing';

                    $db->update(
                        'sales_orders',
                        [
                            'status' => $newStatus,
                            'delivery_date' => $newStatus === 'shipped' ? date('Y-m-d') : null
                        ],
                        'id = ?',
                        [$orderId]
                    );

                    $db->commit();

                    // Email notification
                    $soForEmail = $db->fetchOne(
                        "SELECT so.order_number, COALESCE(c.name, 'Walk-in Customer') AS customer_name, so.total_amount
                         FROM sales_orders so
                         LEFT JOIN customers c ON so.customer_id = c.id
                         WHERE so.id = ?",
                        [$orderId]
                    );
                    if ($soForEmail) {
                        sendOrderNotifications($db, ['manage_orders', 'manage_inventory'], 'sales', $soForEmail['order_number'],
                            'Quantities Updated (' . ucfirst($newStatus) . ')', [
                            'Customer'     => $soForEmail['customer_name'],
                            'Total Amount' => 'SLL ' . number_format((float)($soForEmail['total_amount'] ?? 0), 0),
                            'Order Status' => ucfirst($newStatus),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    header('Location: index.php?page=sales_order_view&id=' . $orderId . '&success=' . urlencode('Shipped quantities updated successfully. Order status is now ' . ucfirst($newStatus)));
                    exit;
                } elseif ($action === 'update_payment_status') {
                    $paymentStatus = $_POST['payment_status'] ?? '';
                    $validPaymentStatuses = ['pending', 'paid', 'overdue'];

                    if (!in_array($paymentStatus, $validPaymentStatuses, true)) {
                        throw new Exception('Invalid payment status');
                    }

                    $db = Database::getInstance();

                    $current = $db->fetchOne(
                        'SELECT payment_status FROM sales_orders WHERE id = ?',
                        [$orderId]
                    );

                    if (!$current) {
                        throw new Exception('Sales order not found');
                    }

                    if (($current['payment_status'] ?? 'pending') === 'paid') {
                        throw new Exception('Payment status cannot be changed once the sales order is marked paid');
                    }

                    $db->update('sales_orders', ['payment_status' => $paymentStatus], 'id = ?', [$orderId]);

                    // Email notification
                    $soForEmail = $db->fetchOne(
                        "SELECT so.order_number, COALESCE(c.name, 'Walk-in Customer') AS customer_name, so.total_amount
                         FROM sales_orders so
                         LEFT JOIN customers c ON so.customer_id = c.id
                         WHERE so.id = ?",
                        [$orderId]
                    );
                    if ($soForEmail) {
                        sendOrderNotifications($db, ['manage_orders'], 'sales', $soForEmail['order_number'],
                            'Payment ' . ucfirst($paymentStatus), [
                            'Customer'       => $soForEmail['customer_name'],
                            'Total Amount'   => 'SLL ' . number_format((float)($soForEmail['total_amount'] ?? 0), 0),
                            'Payment Status' => ucfirst($paymentStatus),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    if ($paymentStatus === 'paid') {
                        header('Location: index.php?page=sales_payment_receipt&id=' . $orderId . '&success=Payment recorded and receipt generated');
                        exit;
                    }

                    header('Location: index.php?page=sales_order_view&id=' . $orderId . '&success=Payment status updated to ' . ucfirst($paymentStatus));
                    exit;
                } elseif ($action === 'cancel_sales_order') {
                    $db = Database::getInstance();
                    $db->update('sales_orders', ['status' => 'cancelled'], 'id = ?', [$orderId]);

                    // Email notification
                    $soForEmail = $db->fetchOne(
                        "SELECT so.order_number, COALESCE(c.name, 'Walk-in Customer') AS customer_name, so.total_amount
                         FROM sales_orders so
                         LEFT JOIN customers c ON so.customer_id = c.id
                         WHERE so.id = ?",
                        [$orderId]
                    );
                    if ($soForEmail) {
                        sendOrderNotifications($db, ['manage_orders'], 'sales', $soForEmail['order_number'], 'cancelled', [
                            'Customer'     => $soForEmail['customer_name'],
                            'Total Amount' => 'SLL ' . number_format((float)($soForEmail['total_amount'] ?? 0), 0),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    header('Location: index.php?page=sales_order_view&id=' . $orderId . '&success=Sales order cancelled');
                    exit;
                } elseif ($action === 'delete_sales_order') {
                    if ($orderId <= 0) {
                        throw new Exception('Invalid sales order selected');
                    }

                    $db = Database::getInstance();
                    $current = $db->fetchOne('SELECT status FROM sales_orders WHERE id = ?', [$orderId]);

                    if (!$current) {
                        throw new Exception('Sales order not found');
                    }

                    if (($current['status'] ?? '') !== 'cancelled') {
                        throw new Exception('Only cancelled sales orders can be deleted');
                    }

                    $db->delete('sales_orders', 'id = ?', [$orderId]);
                    header('Location: index.php?page=sales_orders&success=Cancelled sales order deleted permanently');
                    exit;
                }
                break;

            case 'reconciliation':
                if (!$auth->hasPermission('manage_users')) {
                    throw new Exception('Permission denied');
                }

                if (($_POST['action'] ?? '') === 'run_reconciliation_repair') {
                    require_once 'classes/Database.php';
                    $db = Database::getInstance();

                    $db->beginTransaction();

                    $salesItemsUpdated = $db->query(
                        "UPDATE sales_order_items
                         SET total_price = ROUND(COALESCE(quantity_ordered,0) * COALESCE(unit_price,0), 2)
                         WHERE ROUND(COALESCE(total_price,0),2)
                            <> ROUND(COALESCE(quantity_ordered,0) * COALESCE(unit_price,0), 2)"
                    )->rowCount();

                    $purchaseItemsUpdated = $db->query(
                        "UPDATE purchase_order_items
                         SET total_price = ROUND(COALESCE(quantity_ordered,0) * COALESCE(unit_price,0), 2)
                         WHERE ROUND(COALESCE(total_price,0),2)
                            <> ROUND(COALESCE(quantity_ordered,0) * COALESCE(unit_price,0), 2)"
                    )->rowCount();

                    $salesHeadersUpdated = $db->query(
                        "UPDATE sales_orders so
                         LEFT JOIN (
                             SELECT order_id, COALESCE(SUM(total_price),0) AS item_total
                             FROM sales_order_items GROUP BY order_id
                         ) t ON t.order_id = so.id
                                 SET so.total_amount = ROUND(COALESCE(t.item_total,0)
                                                             - COALESCE(so.wht_amount,0)
                                                             + COALESCE(so.tax_amount,0)
                                                             - COALESCE(so.discount_amount,0), 2)
                         WHERE ROUND(COALESCE(so.total_amount,0),2)
                                     <> ROUND(COALESCE(t.item_total,0) - COALESCE(so.wht_amount,0) + COALESCE(so.tax_amount,0) - COALESCE(so.discount_amount,0), 2)"
                    )->rowCount();

                    $purchaseHeadersUpdated = $db->query(
                        "UPDATE purchase_orders po
                         LEFT JOIN (
                             SELECT po_id, COALESCE(SUM(total_price),0) AS item_total
                             FROM purchase_order_items GROUP BY po_id
                         ) t ON t.po_id = po.id
                                 SET po.total_amount = ROUND(COALESCE(t.item_total,0)
                                                             - COALESCE(po.wht_amount,0)
                                                             + COALESCE(po.tax_amount,0)
                                                             - COALESCE(po.discount_amount,0), 2)
                         WHERE ROUND(COALESCE(po.total_amount,0),2)
                                     <> ROUND(COALESCE(t.item_total,0) - COALESCE(po.wht_amount,0) + COALESCE(po.tax_amount,0) - COALESCE(po.discount_amount,0), 2)"
                    )->rowCount();

                    $performedBy = (int)($db->fetchOne("SELECT id FROM users ORDER BY id ASC LIMIT 1")['id'] ?? 0);
                    if ($performedBy <= 0) {
                        $db->rollback();
                        throw new Exception('No users found for reconciliation performed_by reference.');
                    }

                    $rows = $db->fetchAll(
                        "SELECT
                             pi.product_id, pi.warehouse_id,
                             COALESCE(pi.quantity,0) AS current_qty,
                             COALESCE(SUM(
                                 CASE
                                     WHEN sm.to_warehouse_id   = pi.warehouse_id THEN  sm.quantity
                                     WHEN sm.from_warehouse_id = pi.warehouse_id THEN -sm.quantity
                                     ELSE 0
                                 END
                             ),0) AS net_movement
                         FROM product_inventory pi
                         LEFT JOIN stock_movements sm
                             ON sm.product_id = pi.product_id
                             AND (sm.to_warehouse_id = pi.warehouse_id
                                  OR sm.from_warehouse_id = pi.warehouse_id)
                         GROUP BY pi.product_id, pi.warehouse_id, pi.quantity"
                    );

                    $movementFixes = 0;
                    foreach ($rows as $row) {
                        $delta = (int)$row['current_qty'] - (int)$row['net_movement'];
                        if ($delta === 0) continue;
                        if ($delta > 0) {
                            $db->insert('stock_movements', [
                                'product_id'       => (int)$row['product_id'],
                                'from_warehouse_id' => null,
                                'to_warehouse_id'  => (int)$row['warehouse_id'],
                                'movement_type'    => 'adjustment',
                                'quantity'         => $delta,
                                'reference_id'     => null,
                                'reference_type'   => 'reconciliation',
                                'reason'           => 'Auto-reconcile: align movement history with current inventory',
                                'performed_by'     => $performedBy
                            ]);
                        } else {
                            $db->insert('stock_movements', [
                                'product_id'       => (int)$row['product_id'],
                                'from_warehouse_id' => (int)$row['warehouse_id'],
                                'to_warehouse_id'  => null,
                                'movement_type'    => 'adjustment',
                                'quantity'         => abs($delta),
                                'reference_id'     => null,
                                'reference_type'   => 'reconciliation',
                                'reason'           => 'Auto-reconcile: align movement history with current inventory',
                                'performed_by'     => $performedBy
                            ]);
                        }
                        $movementFixes++;
                    }

                    $db->commit();

                    $msg = 'Repair complete — sales items: ' . $salesItemsUpdated
                         . ', purchase items: ' . $purchaseItemsUpdated
                         . ', sales headers: ' . $salesHeadersUpdated
                         . ', purchase headers: ' . $purchaseHeadersUpdated
                         . ', movement adjustments: ' . $movementFixes . '.';
                    header('Location: index.php?page=reconciliation&repaired=' . urlencode($msg));
                    exit;
                }
                break;

            case 'purchase_order_view':
                if (!$auth->hasPermission('manage_orders')) {
                    throw new Exception('Permission denied');
                }

                $action = $_POST['action'] ?? '';
                $orderId = (int)($_POST['order_id'] ?? 0);

                if ($action === 'update_purchase_order_status') {
                    $status = $_POST['status'] ?? '';
                    $validStatuses = ['draft', 'pending', 'approved', 'ordered', 'received', 'cancelled'];
                    
                    if (!in_array($status, $validStatuses)) {
                        throw new Exception('Invalid status');
                    }

                    $db = Database::getInstance();

                    if ($status === 'received') {
                        $receivingTotals = $db->fetchOne(
                            'SELECT COALESCE(SUM(quantity_received), 0) AS total_received FROM purchase_order_items WHERE po_id = ?',
                            [$orderId]
                        );

                        if ((int)($receivingTotals['total_received'] ?? 0) <= 0) {
                            header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&error=' . urlencode('You cannot receive 0 goods, please enter value greater than 0'));
                            exit;
                        }
                    }

                    $db->update('purchase_orders', ['status' => $status], 'id = ?', [$orderId]);

                    // Email notification
                    $poForEmail = $db->fetchOne(
                        "SELECT po.po_number, s.name AS supplier_name, po.total_amount
                         FROM purchase_orders po
                         LEFT JOIN suppliers s ON po.supplier_id = s.id
                         WHERE po.id = ?",
                        [$orderId]
                    );
                    if ($poForEmail) {
                        $notifyPerms = ($status === 'received')
                            ? ['manage_orders', 'manage_inventory']
                            : ['manage_orders'];
                        sendOrderNotifications($db, $notifyPerms, 'purchase', $poForEmail['po_number'], $status, [
                            'Supplier'     => $poForEmail['supplier_name'] ?? 'N/A',
                            'Total Amount' => 'SLL ' . number_format((float)($poForEmail['total_amount'] ?? 0), 0),
                            'New Status'   => ucfirst(str_replace('_', ' ', $status)),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&success=Purchase order status updated to ' . ucfirst(str_replace('_', ' ', $status)));
                    exit;
                } elseif ($action === 'update_purchase_received_quantities') {
                    if ($orderId <= 0) {
                        throw new Exception('Invalid purchase order selected');
                    }

                    $db = Database::getInstance();
                    $order = $db->fetchOne('SELECT status, warehouse_id FROM purchase_orders WHERE id = ?', [$orderId]);

                    if (!$order) {
                        throw new Exception('Purchase order not found');
                    }

                    if (($order['status'] ?? '') !== 'ordered') {
                        throw new Exception('Received quantities can only be updated when order status is ordered');
                    }

                    $receivedPayload = $_POST['quantity_received'] ?? [];
                    if (!is_array($receivedPayload)) {
                        throw new Exception('Invalid received quantities payload');
                    }

                    $items = $db->fetchAll(
                        'SELECT id, product_id, quantity_ordered, quantity_received FROM purchase_order_items WHERE po_id = ?',
                        [$orderId]
                    );

                    $db->beginTransaction();
                    $netStockDelta = 0;
                    $updatedProductIds = [];

                    foreach ($items as $item) {
                        $itemId = (int)$item['id'];
                        $productId = (int)($item['product_id'] ?? 0);
                        $orderedQty = (int)($item['quantity_ordered'] ?? 0);
                        $oldReceivedQty = (int)($item['quantity_received'] ?? 0);
                        $inputQty = isset($receivedPayload[$itemId]) ? (int)$receivedPayload[$itemId] : 0;

                        if ($inputQty < 0) {
                            $inputQty = 0;
                        }
                        if ($inputQty > $orderedQty) {
                            $inputQty = $orderedQty;
                        }

                        $deltaReceived = $inputQty - $oldReceivedQty;

                        if ($deltaReceived !== 0 && $productId > 0) {
                            $netStockDelta += $deltaReceived;
                            $updatedProductIds[$productId] = true;

                            $warehouseId = (int)($order['warehouse_id'] ?? 0);
                            if ($warehouseId <= 0) {
                                throw new Exception('Invalid warehouse for purchase order inventory update');
                            }

                            $inventory = $db->fetchOne(
                                'SELECT id, quantity FROM product_inventory WHERE product_id = ? AND warehouse_id = ?',
                                [$productId, $warehouseId]
                            );

                            if ($inventory) {
                                $newInventoryQty = (int)($inventory['quantity'] ?? 0) + $deltaReceived;
                                if ($newInventoryQty < 0) {
                                    throw new Exception('Inventory cannot be negative while applying received quantity update');
                                }

                                $db->update(
                                    'product_inventory',
                                    ['quantity' => $newInventoryQty],
                                    'id = ?',
                                    [(int)$inventory['id']]
                                );
                            } else {
                                if ($deltaReceived < 0) {
                                    throw new Exception('Cannot reduce stock below zero for a product with no inventory record');
                                }

                                $db->insert('product_inventory', [
                                    'product_id' => $productId,
                                    'warehouse_id' => $warehouseId,
                                    'quantity' => $deltaReceived,
                                    'reserved_quantity' => 0,
                                    'damaged_quantity' => 0
                                ]);
                            }

                            $db->insert('stock_movements', [
                                'product_id' => $productId,
                                'from_warehouse_id' => $deltaReceived < 0 ? $warehouseId : null,
                                'to_warehouse_id' => $deltaReceived > 0 ? $warehouseId : null,
                                'movement_type' => $deltaReceived > 0 ? 'purchase' : 'adjustment',
                                'quantity' => abs($deltaReceived),
                                'reference_id' => $orderId,
                                'reference_type' => 'purchase_order',
                                'reason' => 'PO received quantity update',
                                'performed_by' => $_SESSION['user_id']
                            ]);
                        }

                        $db->update(
                            'purchase_order_items',
                            [
                                'quantity_received' => $inputQty,
                                'received_date' => $inputQty > 0 ? date('Y-m-d') : null
                            ],
                            'id = ?',
                            [$itemId]
                        );
                    }

                    $progress = $db->fetchOne(
                        "SELECT
                            COUNT(*) AS total_items,
                            SUM(CASE WHEN quantity_received >= quantity_ordered THEN 1 ELSE 0 END) AS fully_received_items
                         FROM purchase_order_items
                         WHERE po_id = ?",
                        [$orderId]
                    );

                    $totalItems = (int)($progress['total_items'] ?? 0);
                    $fullyReceivedItems = (int)($progress['fully_received_items'] ?? 0);
                    $newStatus = ($totalItems > 0 && $fullyReceivedItems === $totalItems) ? 'received' : 'ordered';

                    $db->update(
                        'purchase_orders',
                        [
                            'status' => $newStatus,
                            'actual_delivery_date' => $newStatus === 'received' ? date('Y-m-d') : null
                        ],
                        'id = ?',
                        [$orderId]
                    );

                    $db->commit();

                    // Email notification
                    $poForEmail = $db->fetchOne(
                        "SELECT po.po_number, s.name AS supplier_name, po.total_amount
                         FROM purchase_orders po
                         LEFT JOIN suppliers s ON po.supplier_id = s.id
                         WHERE po.id = ?",
                        [$orderId]
                    );
                    if ($poForEmail) {
                        $deltaLabelNotif = ($netStockDelta >= 0 ? '+' : '') . $netStockDelta;
                        sendOrderNotifications($db, ['manage_orders', 'manage_inventory'], 'purchase', $poForEmail['po_number'],
                            'Quantities Updated (' . ucfirst($newStatus) . ')', [
                            'Supplier'     => $poForEmail['supplier_name'] ?? 'N/A',
                            'Total Amount' => 'SLL ' . number_format((float)($poForEmail['total_amount'] ?? 0), 0),
                            'Order Status' => ucfirst($newStatus),
                            'Stock Change' => $deltaLabelNotif . ' units',
                        ], $_SESSION['username'] ?? 'System');
                    }

                    $deltaLabel = ($netStockDelta >= 0 ? '+' : '') . $netStockDelta;
                    $updatedProductsCount = count($updatedProductIds);
                    $successMessage = 'Received quantities updated successfully. Stock updated by '
                        . $deltaLabel . ' units across ' . $updatedProductsCount
                        . ' product' . ($updatedProductsCount === 1 ? '' : 's')
                        . '. Order status is now ' . ucfirst($newStatus);

                    header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&success=' . urlencode($successMessage));
                    exit;
                } elseif ($action === 'update_purchase_payment_status') {
                    $paymentStatus = $_POST['payment_status'] ?? '';
                    $validPaymentStatuses = ['pending', 'paid', 'overdue'];

                    if (!in_array($paymentStatus, $validPaymentStatuses, true)) {
                        throw new Exception('Invalid payment status');
                    }

                    $db = Database::getInstance();

                    $current = $db->fetchOne(
                        'SELECT payment_status FROM purchase_orders WHERE id = ?',
                        [$orderId]
                    );

                    if (!$current) {
                        throw new Exception('Purchase order not found');
                    }

                    if (($current['payment_status'] ?? 'pending') === 'paid') {
                        throw new Exception('Payment status cannot be changed once the purchase order is marked paid');
                    }

                    $db->update('purchase_orders', ['payment_status' => $paymentStatus], 'id = ?', [$orderId]);

                    // Email notification
                    $poForEmail = $db->fetchOne(
                        "SELECT po.po_number, s.name AS supplier_name, po.total_amount
                         FROM purchase_orders po
                         LEFT JOIN suppliers s ON po.supplier_id = s.id
                         WHERE po.id = ?",
                        [$orderId]
                    );
                    if ($poForEmail) {
                        sendOrderNotifications($db, ['manage_orders'], 'purchase', $poForEmail['po_number'],
                            'Payment ' . ucfirst($paymentStatus), [
                            'Supplier'       => $poForEmail['supplier_name'] ?? 'N/A',
                            'Total Amount'   => 'SLL ' . number_format((float)($poForEmail['total_amount'] ?? 0), 0),
                            'Payment Status' => ucfirst($paymentStatus),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&success=Payment status updated to ' . ucfirst($paymentStatus));
                    exit;
                } elseif ($action === 'cancel_purchase_order') {
                    $db = Database::getInstance();
                    $db->update('purchase_orders', ['status' => 'cancelled'], 'id = ?', [$orderId]);

                    // Email notification
                    $poForEmail = $db->fetchOne(
                        "SELECT po.po_number, s.name AS supplier_name, po.total_amount
                         FROM purchase_orders po
                         LEFT JOIN suppliers s ON po.supplier_id = s.id
                         WHERE po.id = ?",
                        [$orderId]
                    );
                    if ($poForEmail) {
                        sendOrderNotifications($db, ['manage_orders'], 'purchase', $poForEmail['po_number'], 'cancelled', [
                            'Supplier'     => $poForEmail['supplier_name'] ?? 'N/A',
                            'Total Amount' => 'SLL ' . number_format((float)($poForEmail['total_amount'] ?? 0), 0),
                        ], $_SESSION['username'] ?? 'System');
                    }

                    header('Location: index.php?page=purchase_order_view&id=' . $orderId . '&success=Purchase order cancelled');
                    exit;
                } elseif ($action === 'delete_purchase_order') {
                    if ($orderId <= 0) {
                        throw new Exception('Invalid purchase order selected');
                    }

                    $db = Database::getInstance();
                    $current = $db->fetchOne('SELECT status FROM purchase_orders WHERE id = ?', [$orderId]);

                    if (!$current) {
                        throw new Exception('Purchase order not found');
                    }

                    if (($current['status'] ?? '') !== 'cancelled') {
                        throw new Exception('Only cancelled purchase orders can be deleted');
                    }

                    $db->delete('purchase_orders', 'id = ?', [$orderId]);
                    header('Location: index.php?page=purchase_orders&success=Cancelled purchase order deleted permanently');
                    exit;
                }
                break;
        }
    } catch (Exception $e) {
        if ($page === 'sales_order_add') {
            header('Location: index.php?page=sales_order_add&error=' . urlencode($e->getMessage()));
            exit;
        }

        $error = $e->getMessage();
    }
}

$headerLogoWebPath = '';
$headerLogoCandidates = [
    'uploads/logo.png',
    'uploads/logo.jpg',
    'uploads/logo.jpeg',
    'uploads/logo.webp',
    'uploads/mack-pharmacy-logo.png',
    'uploads/mack-pharmacy.png'
];

foreach ($headerLogoCandidates as $candidate) {
    if (is_file(__DIR__ . '/' . $candidate)) {
        $headerLogoWebPath = $candidate;
        break;
    }
}

$hasHeaderLogo = $headerLogoWebPath !== '';

$styleVersion = is_file(__DIR__ . '/css/style.css') ? (string) filemtime(__DIR__ . '/css/style.css') : '1';
$mainJsVersion = is_file(__DIR__ . '/js/main.js') ? (string) filemtime(__DIR__ . '/js/main.js') : '1';
$uiPolishJsVersion = is_file(__DIR__ . '/js/ui-polish.js') ? (string) filemtime(__DIR__ . '/js/ui-polish.js') : '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mack Pharmacy Inventory Management System</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo urlencode($styleVersion); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <h1 class="app-title<?php echo $hasHeaderLogo ? ' has-logo' : ''; ?>">
                    <span class="pharmacy-logo<?php echo $hasHeaderLogo ? ' has-image' : ''; ?>" aria-hidden="true">
                        <?php if ($hasHeaderLogo): ?>
                            <img src="<?php echo htmlspecialchars($headerLogoWebPath); ?>" alt="" class="pharmacy-logo-image">
                        <?php else: ?>
                            <i class="fas fa-mortar-pestle"></i>
                        <?php endif; ?>
                    </span>
                    <span class="app-title-block">
                        <span class="app-title-text">Mack Pharmacy Stock Inventory System</span>
                        <span class="app-contact-line">5 Freetown Road, Lumley, Freetown, Sierra Leone | +23275886968</span>
                    </span>
                </h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['role']); ?>)</span>
                    <a href="logout.php" class="btn btn-secondary"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </header>

        <div class="main-content">
            <!-- Sidebar -->
            <nav class="sidebar">
                <ul>
                    <li class="nav-main-item">
                        <a href="index.php?page=dashboard" class="nav-main-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>

                    <li class="nav-group <?php echo in_array($page, ['products', 'product_add', 'product_edit', 'product_categories', 'product_types', 'inventory_adjustments', 'purchase_orders', 'purchase_order_add', 'purchase_order_view', 'purchase_order_receipt', 'sales_orders', 'sales_order_add', 'sales_order_view', 'reports'], true) ? 'open' : ''; ?>">
                        <button type="button" class="nav-group-toggle" aria-expanded="<?php echo in_array($page, ['products', 'product_add', 'product_edit', 'product_categories', 'product_types', 'inventory_adjustments', 'purchase_orders', 'purchase_order_add', 'purchase_order_view', 'purchase_order_receipt', 'sales_orders', 'sales_order_add', 'sales_order_view', 'reports'], true) ? 'true' : 'false'; ?>">
                            <span class="nav-group-title"><i class="fas fa-boxes-stacked"></i> Inventory</span>
                            <i class="fas fa-chevron-down nav-group-caret" aria-hidden="true"></i>
                        </button>
                        <ul class="nav-submenu">
                            <li><a href="index.php?page=products" class="<?php echo in_array($page, ['products', 'product_add', 'product_edit'], true) ? 'active' : ''; ?>"><i class="fas fa-box"></i> Products</a></li>
                            <?php if ($auth->hasPermission('manage_inventory')): ?>
                            <li><a href="index.php?page=product_categories" class="<?php echo $page === 'product_categories' ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Product Categories</a></li>
                            <li><a href="index.php?page=product_types" class="<?php echo $page === 'product_types' ? 'active' : ''; ?>"><i class="fas fa-layer-group"></i> Product Types</a></li>
                            <li><a href="index.php?page=inventory_adjustments" class="<?php echo $page === 'inventory_adjustments' ? 'active' : ''; ?>"><i class="fas fa-sliders-h"></i> Inventory Adjustments</a></li>
                            <?php endif; ?>
                            <li><a href="index.php?page=purchase_orders" class="<?php echo in_array($page, ['purchase_orders', 'purchase_order_add', 'purchase_order_view', 'purchase_order_receipt'], true) ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Purchase Orders</a></li>
                            <li><a href="index.php?page=sales_orders" class="<?php echo in_array($page, ['sales_orders', 'sales_order_add', 'sales_order_view'], true) ? 'active' : ''; ?>"><i class="fas fa-truck"></i> Sales Orders</a></li>
                            <li><a href="index.php?page=reports" class="<?php echo $page === 'reports' ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Reports</a></li>
                        </ul>
                    </li>

                    <?php if ($auth->hasPermission('manage_inventory')): ?>
                    <li class="nav-main-item">
                        <a href="index.php?page=stores" class="nav-main-link <?php echo $page === 'stores' ? 'active' : ''; ?>"><i class="fas fa-store"></i> Stores</a>
                    </li>
                    <?php endif; ?>

                    <?php if ($auth->hasPermission('manage_orders')): ?>
                    <li class="nav-group <?php echo in_array($page, ['suppliers', 'customers'], true) ? 'open' : ''; ?>">
                        <button type="button" class="nav-group-toggle" aria-expanded="<?php echo in_array($page, ['suppliers', 'customers'], true) ? 'true' : 'false'; ?>">
                            <span class="nav-group-title"><i class="fas fa-handshake"></i> Business Partners</span>
                            <i class="fas fa-chevron-down nav-group-caret" aria-hidden="true"></i>
                        </button>
                        <ul class="nav-submenu">
                            <li><a href="index.php?page=suppliers" class="<?php echo $page === 'suppliers' ? 'active' : ''; ?>"><i class="fas fa-truck-loading"></i> Suppliers</a></li>
                            <li><a href="index.php?page=customers" class="<?php echo $page === 'customers' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Customers</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <?php if ($auth->hasPermission('manage_users')): ?>
                    <li class="nav-group <?php echo in_array($page, ['users', 'admin_health_check', 'reconciliation', 'product_deletion_reconciliation'], true) ? 'open' : ''; ?>">
                        <button type="button" class="nav-group-toggle" aria-expanded="<?php echo in_array($page, ['users', 'admin_health_check', 'reconciliation', 'product_deletion_reconciliation'], true) ? 'true' : 'false'; ?>">
                            <span class="nav-group-title"><i class="fas fa-user-shield"></i> Administration</span>
                            <i class="fas fa-chevron-down nav-group-caret" aria-hidden="true"></i>
                        </button>
                        <ul class="nav-submenu">
                            <li><a href="index.php?page=users" class="<?php echo $page === 'users' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a></li>
                            <li><a href="index.php?page=admin_health_check" class="<?php echo $page === 'admin_health_check' ? 'active' : ''; ?>"><i class="fas fa-heartbeat"></i> Admin Health</a></li>
                            <li><a href="index.php?page=reconciliation" class="<?php echo $page === 'reconciliation' ? 'active' : ''; ?>"><i class="fas fa-shield-alt"></i> Reconciliation</a></li>
                            <li><a href="index.php?page=product_deletion_reconciliation" class="<?php echo $page === 'product_deletion_reconciliation' ? 'active' : ''; ?>"><i class="fas fa-trash-restore"></i> Product Deletions</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Main Content Area -->
            <main class="content">
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php
                // Include page content
                switch ($page) {
                    case 'dashboard':
                        include 'pages/dashboard.php';
                        break;
                    case 'products':
                        include 'pages/products.php';
                        break;
                    case 'product_categories':
                        include 'pages/product_categories.php';
                        break;
                    case 'product_types':
                        include 'pages/product_types.php';
                        break;
                    case 'category_bulk_upload':
                        include 'pages/category_bulk_upload.php';
                        break;
                    case 'product_add':
                        include 'pages/product_add.php';
                        break;
                    case 'product_edit':
                        include 'pages/product_edit.php';
                        break;
                    case 'product_bulk_upload':
                        include 'pages/product_bulk_upload.php';
                        break;
                    case 'inventory_adjustments':
                        include 'pages/inventory_adjustments.php';
                        break;
                    case 'stores':
                        include 'pages/stores.php';
                        break;
                    case 'suppliers':
                        include 'pages/suppliers.php';
                        break;
                    case 'customers':
                        include 'pages/customers.php';
                        break;
                    case 'purchase_orders':
                        include 'pages/purchase_orders.php';
                        break;
                    case 'purchase_order_add':
                        include 'pages/purchase_order_add.php';
                        break;
                    case 'purchase_order_view':
                        include 'pages/purchase_order_view.php';
                        break;
                    case 'purchase_order_receipt':
                        include 'pages/purchase_order_receipt.php';
                        break;
                    case 'sales_orders':
                        include 'pages/sales_orders.php';
                        break;
                    case 'sales_order_add':
                        include 'pages/sales_order_add.php';
                        break;
                    case 'sales_order_view':
                        include 'pages/sales_order_view.php';
                        break;
                    case 'sales_delivery_note':
                        include 'pages/sales_delivery_note.php';
                        break;
                    case 'sales_payment_receipt':
                        include 'pages/sales_payment_receipt.php';
                        break;
                    case 'sales_invoice':
                        include 'pages/sales_invoice.php';
                        break;
                    case 'reports':
                        include 'pages/reports.php';
                        break;
                    case 'users':
                        include 'pages/users.php';
                        break;
                    case 'admin_health_check':
                        include 'pages/admin_health_check.php';
                        break;
                    case 'reconciliation':
                        include 'pages/reconciliation.php';
                        break;
                    case 'product_deletion_reconciliation':
                        include 'pages/product_deletion_reconciliation.php';
                        break;
                    default:
                        include 'pages/dashboard.php';
                }
                ?>
            </main>
        </div>
    </div>

    <script src="js/main.js?v=<?php echo urlencode($mainJsVersion); ?>"></script>
    <script src="js/ui-polish.js?v=<?php echo urlencode($uiPolishJsVersion); ?>"></script>
</body>
</html>