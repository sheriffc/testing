<?php
/**
 * Improved Comprehensive CRUD Operations Test
 * Tests all Update, Edit, and Delete operations with valid data
 */

// Mock session for CLI/test environment
if (!isset($_SESSION)) {
    $_SESSION = ['user_id' => 1];
}

require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Product.php';
require_once 'classes/SalesOrder.php';
require_once 'classes/PurchaseOrder.php';
require_once 'classes/Auth.php';

$db = Database::getInstance();

// Test results
$results = [];
$testCount = 0;
$passCount = 0;

function test($name, $condition, &$testCount, &$passCount, &$results) {
    $testCount++;
    $status = $condition ? '✓ PASS' : '✗ FAIL';
    $results[] = "$status: $name";
    if ($condition) $passCount++;
    echo ($condition ? "✓" : "✗") . " " . $name . "\n";
}

echo "=" . str_repeat("=", 78) . "\n";
echo "COMPREHENSIVE CRUD OPERATIONS TEST\n";
echo "=" . str_repeat("=", 78) . "\n\n";

// ============================================================================
// SETUP: Get valid IDs from database
// ============================================================================
echo "[SETUP] Fetching valid test IDs from database...\n";
echo "-" . str_repeat("-", 78) . "\n";

$category = $db->fetchOne("SELECT id FROM categories LIMIT 1");
$warehouse = $db->fetchOne("SELECT id FROM warehouses LIMIT 1");
$supplier = $db->fetchOne("SELECT id FROM suppliers LIMIT 1");
$product_id = $db->fetchOne("SELECT id FROM products LIMIT 1");

$catId = $category['id'] ?? 1;
$whId = $warehouse['id'] ?? 1;
$suppId = $supplier['id'] ?? 1;
$prodId = $product_id['id'] ?? 1;

echo "Using Category ID: $catId\n";
echo "Using Warehouse ID: $whId\n";
echo "Using Supplier ID: $suppId\n";
echo "Using Product ID: $prodId\n\n";

try {
    $auth = new Auth();
    $product = new Product();
    $salesOrder = new SalesOrder();
    $purchaseOrder = new PurchaseOrder();

    // ============================================================================
    // 1. PRODUCT UPDATE TESTS
    // ============================================================================
    echo "[1] PRODUCT UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a test product
        $productData = [
            'sku' => 'TEST-UPDATE-' . time(),
            'name' => 'Test Product for Update',
            'description' => 'Original description',
            'category_id' => $catId,
            'unit' => 'Piece',
            'selling_price' => 5000,
            'cost_price' => 3000,
            'status' => 'active'
        ];
        $testProductId = $product->create($productData);
        test("✓ Product created for update test", $testProductId > 0, $testCount, $passCount, $results);

        // Update product
        $updateData = [
            'name' => 'Test Product Updated',
            'description' => 'Updated description',
            'selling_price' => 6000,
            'cost_price' => 3500
        ];
        $product->update($testProductId, $updateData);
        
        // Verify update
        $updatedProduct = $product->getById($testProductId);
        test("Product name updated", $updatedProduct['name'] === 'Test Product Updated', $testCount, $passCount, $results);
        test("Product description updated", $updatedProduct['description'] === 'Updated description', $testCount, $passCount, $results);
        test("Product selling price updated", $updatedProduct['selling_price'] == 6000, $testCount, $passCount, $results);

        // Clean up
        $product->update($testProductId, ['status' => 'inactive']);

    } catch (Exception $e) {
        test("Product update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 2. PRODUCT INVENTORY UPDATE TESTS
    // ============================================================================
    echo "\n[2] PRODUCT INVENTORY UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a test product for inventory
        $inventoryProductData = [
            'sku' => 'TEST-INV-' . time(),
            'name' => 'Test Product for Inventory',
            'category_id' => $catId,
            'unit' => 'Piece',
            'selling_price' => 5000,
            'cost_price' => 3000,
            'status' => 'active'
        ];
        $inventoryProductId = $product->create($inventoryProductData);
        test("Inventory test product created", $inventoryProductId > 0, $testCount, $passCount, $results);

        // Add inventory
        $product->updateInventory(
            $inventoryProductId,
            $whId,
            50,
            'purchase_order',
            1,
            'purchase_order_item'
        );
        
        // Verify inventory added
        $inventory = $db->fetchOne(
            "SELECT quantity FROM product_inventory WHERE product_id = ? AND warehouse_id = ?",
            [$inventoryProductId, $whId]
        );
        test("Inventory added to product", $inventory && $inventory['quantity'] == 50, $testCount, $passCount, $results);

        // Update inventory
        $product->updateInventory(
            $inventoryProductId,
            $whId,
            -10,
            'sales_order',
            1,
            'sales_order_item'
        );
        
        // Verify inventory reduced
        $updatedInventory = $db->fetchOne(
            "SELECT quantity FROM product_inventory WHERE product_id = ? AND warehouse_id = ?",
            [$inventoryProductId, $whId]
        );
        test("Inventory reduced correctly", $updatedInventory && $updatedInventory['quantity'] == 40, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Product inventory update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 3. SALES ORDER UPDATE TESTS
    // ============================================================================
    echo "\n[3] SALES ORDER UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a test sales order
        $soData = [
            'warehouse_id' => $whId,
            'order_date' => date('Y-m-d'),
            'tax_amount' => 0,
            'discount_amount' => 0
        ];
        $soId = $salesOrder->create($soData);
        test("Sales order created for update test", $soId > 0, $testCount, $passCount, $results);

        // Update sales order
        $soUpdateData = [
            'tax_amount' => 50000,
            'discount_amount' => 5000
        ];
        $salesOrder->update($soId, $soUpdateData);
        
        // Verify update
        $updatedSO = $salesOrder->getById($soId);
        test("Sales order tax updated", $updatedSO['tax_amount'] == 50000, $testCount, $passCount, $results);
        test("Sales order discount updated", $updatedSO['discount_amount'] == 5000, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Sales order update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 4. SALES ORDER ITEM UPDATE TESTS
    // ============================================================================
    echo "\n[4] SALES ORDER ITEM UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a sales order with items
        $soData = [
            'warehouse_id' => $whId,
            'order_date' => date('Y-m-d'),
            'tax_amount' => 0,
            'discount_amount' => 0
        ];
        $soId = $salesOrder->create($soData);
        
        // Add item to sales order
        $itemId = $salesOrder->addItem($soId, [
            'product_id' => $prodId,
            'warehouse_id' => $whId,
            'quantity_ordered' => 10,
            'unit_price' => 5000
        ]);
        test("Sales order item added", $itemId > 0, $testCount, $passCount, $results);

        // Update item quantity
        $salesOrder->updateItem($itemId, [
            'quantity_ordered' => 15,
            'unit_price' => 5500
        ]);
        
        // Verify update
        $updatedItem = $db->fetchOne(
            "SELECT quantity_ordered, unit_price FROM sales_order_items WHERE id = ?",
            [$itemId]
        );
        test("Sales order item quantity updated", $updatedItem['quantity_ordered'] == 15, $testCount, $passCount, $results);
        test("Sales order item price updated", $updatedItem['unit_price'] == 5500, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Sales order item update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 5. PURCHASE ORDER UPDATE TESTS
    // ============================================================================
    echo "\n[5] PURCHASE ORDER UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a test purchase order
        $poData = [
            'supplier_id' => $suppId,
            'warehouse_id' => $whId,
            'expected_delivery_date' => date('Y-m-d', strtotime('+7 days')),
            'notes' => 'Original notes'
        ];
        $poId = $purchaseOrder->create($poData);
        test("Purchase order created for update test", $poId > 0, $testCount, $passCount, $results);

        // Update purchase order
        $poUpdateData = [
            'notes' => 'Updated notes for purchase order'
        ];
        $purchaseOrder->update($poId, $poUpdateData);
        
        // Verify update
        $updatedPO = $purchaseOrder->getById($poId);
        test("Purchase order notes updated", $updatedPO['notes'] === 'Updated notes for purchase order', $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Purchase order update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 6. PURCHASE ORDER ITEM UPDATE TESTS
    // ============================================================================
    echo "\n[6] PURCHASE ORDER ITEM UPDATE TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a purchase order with items
        $poData = [
            'supplier_id' => $suppId,
            'warehouse_id' => $whId,
            'expected_delivery_date' => date('Y-m-d', strtotime('+7 days'))
        ];
        $poId = $purchaseOrder->create($poData);
        
        // Add item to purchase order
        $poItemId = $purchaseOrder->addItem($poId, [
            'product_id' => $prodId,
            'quantity_ordered' => 20,
            'unit_price' => 3000
        ]);
        test("Purchase order item added", $poItemId > 0, $testCount, $passCount, $results);

        // Update item
        $purchaseOrder->updateItem($poItemId, [
            'quantity_ordered' => 25,
            'unit_price' => 3200
        ]);
        
        // Verify update
        $updatedPOItem = $db->fetchOne(
            "SELECT quantity_ordered, unit_price FROM purchase_order_items WHERE id = ?",
            [$poItemId]
        );
        test("Purchase order item quantity updated", $updatedPOItem['quantity_ordered'] == 25, $testCount, $passCount, $results);
        test("Purchase order item price updated", $updatedPOItem['unit_price'] == 3200, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Purchase order item update operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 7. SALES ORDER DELETE ITEM TESTS
    // ============================================================================
    echo "\n[7] SALES ORDER DELETE ITEM TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a sales order with item to delete
        $soData = [
            'warehouse_id' => $whId,
            'order_date' => date('Y-m-d')
        ];
        $soId = $salesOrder->create($soData);
        
        // Add item
        $delItemId = $salesOrder->addItem($soId, [
            'product_id' => $prodId,
            'warehouse_id' => $whId,
            'quantity_ordered' => 5,
            'unit_price' => 5000
        ]);
        test("Sales order delete item: item created", $delItemId > 0, $testCount, $passCount, $results);

        // Delete item
        $salesOrder->removeItem($delItemId);
        
        // Verify deletion
        $deletedItem = $db->fetchOne(
            "SELECT id FROM sales_order_items WHERE id = ?",
            [$delItemId]
        );
        test("Sales order item deleted", $deletedItem === null, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Sales order delete item operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

    // ============================================================================
    // 8. PURCHASE ORDER DELETE ITEM TESTS
    // ============================================================================
    echo "\n[8] PURCHASE ORDER DELETE ITEM TESTS\n";
    echo "-" . str_repeat("-", 78) . "\n";

    try {
        // Create a purchase order with item to delete
        $poData = [
            'supplier_id' => $suppId,
            'warehouse_id' => $whId,
            'expected_delivery_date' => date('Y-m-d', strtotime('+7 days'))
        ];
        $poId = $purchaseOrder->create($poData);
        
        // Add item
        $delPoItemId = $purchaseOrder->addItem($poId, [
            'product_id' => $prodId,
            'quantity_ordered' => 10,
            'unit_price' => 3000
        ]);
        test("Purchase order delete item: item created", $delPoItemId > 0, $testCount, $passCount, $results);

        // Delete item
        $purchaseOrder->removeItem($delPoItemId);
        
        // Verify deletion
        $deletedPOItem = $db->fetchOne(
            "SELECT id FROM purchase_order_items WHERE id = ?",
            [$delPoItemId]
        );
        test("Purchase order item deleted", $deletedPOItem === null, $testCount, $passCount, $results);

    } catch (Exception $e) {
        test("Purchase order delete item operation", false, $testCount, $passCount, $results);
        echo "Error: " . $e->getMessage() . "\n";
    }

} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
}

// ============================================================================
// SUMMARY
// ============================================================================
echo "\n" . "=" . str_repeat("=", 78) . "\n";
echo "TEST SUMMARY\n";
echo "=" . str_repeat("=", 78) . "\n";
echo "Total Tests: $testCount\n";
echo "Passed: $passCount\n";
echo "Failed: " . ($testCount - $passCount) . "\n";
echo "Success Rate: " . ($testCount > 0 ? round(($passCount / $testCount) * 100, 2) : 0) . "%\n\n";

if ($passCount === $testCount) {
    echo "🎉 ALL TESTS PASSED!\n";
} else {
    echo "⚠️  SOME TESTS FAILED - REVIEW REQUIRED\n";
    if (count($results) > 0) {
        echo "\nTest Results:\n";
        foreach ($results as $result) {
            echo "  " . $result . "\n";
        }
    }
}

echo "\n" . "=" . str_repeat("=", 78) . "\n";
?>
