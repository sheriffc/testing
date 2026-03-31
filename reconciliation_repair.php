<?php
require_once 'config.php';
require_once 'classes/Database.php';

header('Content-Type: application/json; charset=utf-8');

function getCheckCounts($db) {
    return [
        'sales_item_value_mismatch' => (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM sales_order_items
             WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
        )['c'] ?? 0),
        'purchase_item_value_mismatch' => (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM purchase_order_items
             WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
        )['c'] ?? 0),
        'sales_order_total_mismatch' => (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM sales_orders so
             LEFT JOIN (
                 SELECT order_id, COALESCE(SUM(total_price), 0) AS item_total
                 FROM sales_order_items
                 GROUP BY order_id
             ) t ON t.order_id = so.id
             WHERE ROUND(COALESCE(so.total_amount, 0), 2)
                <> ROUND(COALESCE(t.item_total, 0) + COALESCE(so.tax_amount, 0) - COALESCE(so.discount_amount, 0), 2)"
        )['c'] ?? 0),
        'purchase_order_total_mismatch' => (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM purchase_orders po
             LEFT JOIN (
                 SELECT po_id, COALESCE(SUM(total_price), 0) AS item_total
                 FROM purchase_order_items
                 GROUP BY po_id
             ) t ON t.po_id = po.id
             WHERE ROUND(COALESCE(po.total_amount, 0), 2)
                <> ROUND(COALESCE(t.item_total, 0) + COALESCE(po.tax_amount, 0), 2)"
        )['c'] ?? 0),
        'movement_inventory_net_mismatch' => (int)($db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM (
                 SELECT
                     pi.product_id,
                     pi.warehouse_id,
                     COALESCE(SUM(
                         CASE
                             WHEN sm.to_warehouse_id = pi.warehouse_id THEN sm.quantity
                             WHEN sm.from_warehouse_id = pi.warehouse_id THEN -sm.quantity
                             ELSE 0
                         END
                     ), 0) AS net_movement,
                     COALESCE(pi.quantity, 0) AS current_qty
                 FROM product_inventory pi
                 LEFT JOIN stock_movements sm
                    ON sm.product_id = pi.product_id
                    AND (sm.to_warehouse_id = pi.warehouse_id OR sm.from_warehouse_id = pi.warehouse_id)
                 GROUP BY pi.product_id, pi.warehouse_id, pi.quantity
             ) x
             WHERE ROUND(x.net_movement, 2) <> ROUND(x.current_qty, 2)"
        )['c'] ?? 0)
    ];
}

try {
    $db = Database::getInstance();
    $apply = isset($_GET['apply']) && $_GET['apply'] === '1';

    $before = getCheckCounts($db);

    if (!$apply) {
        echo json_encode([
            'status' => 'ok',
            'mode' => 'dry_run',
            'message' => 'Pass apply=1 to execute reconciliation repairs.',
            'before' => $before
        ], JSON_PRETTY_PRINT);
        exit;
    }

    $db->beginTransaction();

    // 1) Recalculate line totals
    $salesItemsUpdated = $db->query(
        "UPDATE sales_order_items
         SET total_price = ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)
         WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
    )->rowCount();

    $purchaseItemsUpdated = $db->query(
        "UPDATE purchase_order_items
         SET total_price = ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)
         WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
    )->rowCount();

    // 2) Recalculate order header totals
    $salesHeadersUpdated = $db->query(
        "UPDATE sales_orders so
         LEFT JOIN (
            SELECT order_id, COALESCE(SUM(total_price), 0) AS item_total
            FROM sales_order_items
            GROUP BY order_id
         ) t ON t.order_id = so.id
         SET so.total_amount = ROUND(COALESCE(t.item_total, 0) + COALESCE(so.tax_amount, 0) - COALESCE(so.discount_amount, 0), 2)
         WHERE ROUND(COALESCE(so.total_amount, 0), 2)
            <> ROUND(COALESCE(t.item_total, 0) + COALESCE(so.tax_amount, 0) - COALESCE(so.discount_amount, 0), 2)"
    )->rowCount();

    $purchaseHeadersUpdated = $db->query(
        "UPDATE purchase_orders po
         LEFT JOIN (
            SELECT po_id, COALESCE(SUM(total_price), 0) AS item_total
            FROM purchase_order_items
            GROUP BY po_id
         ) t ON t.po_id = po.id
         SET po.total_amount = ROUND(COALESCE(t.item_total, 0) + COALESCE(po.tax_amount, 0), 2)
         WHERE ROUND(COALESCE(po.total_amount, 0), 2)
            <> ROUND(COALESCE(t.item_total, 0) + COALESCE(po.tax_amount, 0), 2)"
    )->rowCount();

    // 3) Reconcile movement-vs-inventory by posting balancing adjustment movements
    $performedBy = (int)($db->fetchOne("SELECT id FROM users ORDER BY id ASC LIMIT 1")['id'] ?? 0);
    if ($performedBy <= 0) {
        throw new Exception('No users found for reconciliation performed_by reference.');
    }

    $rows = $db->fetchAll(
        "SELECT
            pi.product_id,
            pi.warehouse_id,
            COALESCE(pi.quantity, 0) AS current_qty,
            COALESCE(SUM(
                CASE
                    WHEN sm.to_warehouse_id = pi.warehouse_id THEN sm.quantity
                    WHEN sm.from_warehouse_id = pi.warehouse_id THEN -sm.quantity
                    ELSE 0
                END
            ), 0) AS net_movement
         FROM product_inventory pi
         LEFT JOIN stock_movements sm
            ON sm.product_id = pi.product_id
            AND (sm.to_warehouse_id = pi.warehouse_id OR sm.from_warehouse_id = pi.warehouse_id)
         GROUP BY pi.product_id, pi.warehouse_id, pi.quantity"
    );

    $movementFixes = 0;

    foreach ($rows as $row) {
        $currentQty = (int)$row['current_qty'];
        $netMovement = (int)$row['net_movement'];
        $delta = $currentQty - $netMovement;

        if ($delta === 0) {
            continue;
        }

        if ($delta > 0) {
            // Need positive movement into warehouse
            $db->insert('stock_movements', [
                'product_id' => (int)$row['product_id'],
                'from_warehouse_id' => null,
                'to_warehouse_id' => (int)$row['warehouse_id'],
                'movement_type' => 'adjustment',
                'quantity' => $delta,
                'reference_id' => null,
                'reference_type' => 'reconciliation',
                'reason' => 'Auto-reconcile: align stock movement history with current inventory',
                'performed_by' => $performedBy
            ]);
        } else {
            // Need negative movement out of warehouse
            $db->insert('stock_movements', [
                'product_id' => (int)$row['product_id'],
                'from_warehouse_id' => (int)$row['warehouse_id'],
                'to_warehouse_id' => null,
                'movement_type' => 'adjustment',
                'quantity' => abs($delta),
                'reference_id' => null,
                'reference_type' => 'reconciliation',
                'reason' => 'Auto-reconcile: align stock movement history with current inventory',
                'performed_by' => $performedBy
            ]);
        }

        $movementFixes++;
    }

    $db->commit();

    $after = getCheckCounts($db);

    echo json_encode([
        'status' => 'ok',
        'mode' => 'apply',
        'updates' => [
            'sales_items_updated' => $salesItemsUpdated,
            'purchase_items_updated' => $purchaseItemsUpdated,
            'sales_headers_updated' => $salesHeadersUpdated,
            'purchase_headers_updated' => $purchaseHeadersUpdated,
            'movement_adjustments_inserted' => $movementFixes
        ],
        'before' => $before,
        'after' => $after
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    try {
        $db = isset($db) ? $db : null;
        if ($db) {
            $db->rollback();
        }
    } catch (Throwable $ignored) {
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
