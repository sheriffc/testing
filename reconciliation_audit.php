<?php
require_once 'config.php';
require_once 'classes/Database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::getInstance();

    $checks = [];

    // 1) Relationship integrity checks
    $checks['orphan_sales_order_items'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM sales_order_items soi
         LEFT JOIN sales_orders so ON so.id = soi.order_id
         LEFT JOIN products p ON p.id = soi.product_id
         LEFT JOIN warehouses w ON w.id = soi.warehouse_id
         WHERE so.id IS NULL OR p.id IS NULL OR w.id IS NULL"
    )['c'] ?? 0);

    $checks['orphan_purchase_order_items'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM purchase_order_items poi
         LEFT JOIN purchase_orders po ON po.id = poi.po_id
         LEFT JOIN products p ON p.id = poi.product_id
         WHERE po.id IS NULL OR p.id IS NULL"
    )['c'] ?? 0);

    $checks['orphan_inventory_rows'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM product_inventory pi
         LEFT JOIN products p ON p.id = pi.product_id
         LEFT JOIN warehouses w ON w.id = pi.warehouse_id
         WHERE p.id IS NULL OR w.id IS NULL"
    )['c'] ?? 0);

    // 2) Line value reconciliation
    $checks['sales_item_value_mismatch'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM sales_order_items
         WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
    )['c'] ?? 0);

    $checks['purchase_item_value_mismatch'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM purchase_order_items
         WHERE ROUND(COALESCE(total_price, 0), 2) <> ROUND(COALESCE(quantity_ordered, 0) * COALESCE(unit_price, 0), 2)"
    )['c'] ?? 0);

    // 3) Header totals reconciliation
    $checks['sales_order_total_mismatch'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM sales_orders so
         LEFT JOIN (
             SELECT order_id, COALESCE(SUM(total_price), 0) AS item_total
             FROM sales_order_items
             GROUP BY order_id
         ) t ON t.order_id = so.id
         WHERE ROUND(COALESCE(so.total_amount, 0), 2)
             <> ROUND(COALESCE(t.item_total, 0) + COALESCE(so.tax_amount, 0) - COALESCE(so.discount_amount, 0), 2)"
    )['c'] ?? 0);

    $checks['purchase_order_total_mismatch'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM purchase_orders po
         LEFT JOIN (
             SELECT po_id, COALESCE(SUM(total_price), 0) AS item_total
             FROM purchase_order_items
             GROUP BY po_id
         ) t ON t.po_id = po.id
         WHERE ROUND(COALESCE(po.total_amount, 0), 2)
             <> ROUND(COALESCE(t.item_total, 0) + COALESCE(po.tax_amount, 0), 2)"
    )['c'] ?? 0);

    // 4) Quantity consistency checks
    $checks['negative_inventory_quantities'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM product_inventory
         WHERE COALESCE(quantity, 0) < 0
            OR COALESCE(reserved_quantity, 0) < 0
            OR COALESCE(damaged_quantity, 0) < 0"
    )['c'] ?? 0);

    $checks['reserved_greater_than_quantity'] = (int)($db->fetchOne(
        "SELECT COUNT(*) AS c
         FROM product_inventory
         WHERE COALESCE(reserved_quantity, 0) > COALESCE(quantity, 0)"
    )['c'] ?? 0);

    // 5) Movement reconciliation (net movement vs inventory)
    $checks['movement_inventory_net_mismatch'] = (int)($db->fetchOne(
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
    )['c'] ?? 0);

    $failed = 0;
    foreach ($checks as $count) {
        if ($count > 0) {
            $failed++;
        }
    }

    echo json_encode([
        'status' => 'ok',
        'timestamp' => date('c'),
        'summary' => [
            'checks_run' => count($checks),
            'checks_with_issues' => $failed,
            'fully_reconciled' => $failed === 0
        ],
        'checks' => $checks
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
