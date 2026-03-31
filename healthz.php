<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$startedAt = microtime(true);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/classes/Database.php';

$response = [
    'ok' => false,
    'service' => 'mackinventory',
    'timestamp_utc' => gmdate('c'),
    'checks' => [
        'database' => false,
        'tables' => false
    ],
    'details' => [],
    'duration_ms' => 0
];

try {
    $db = Database::getInstance();

    $ping = $db->fetchOne('SELECT 1 AS v');
    $response['checks']['database'] = ((int)($ping['v'] ?? 0) === 1);

    $requiredTables = [
        'users',
        'products',
        'product_inventory',
        'purchase_orders',
        'sales_orders',
        'audit_log'
    ];

    $missing = [];
    foreach ($requiredTables as $table) {
        $existsRow = $db->fetchOne(
            "SELECT COUNT(*) AS c
             FROM information_schema.tables
             WHERE table_schema = ? AND table_name = ?",
            [DB_NAME, $table]
        );

        if ((int)($existsRow['c'] ?? 0) === 0) {
            $missing[] = $table;
        }
    }

    $response['checks']['tables'] = empty($missing);
    $response['details']['missing_tables'] = $missing;

    $response['ok'] = $response['checks']['database'] && $response['checks']['tables'];
} catch (Throwable $e) {
    $response['details']['error'] = $e->getMessage();
}

$response['duration_ms'] = (int)round((microtime(true) - $startedAt) * 1000);

http_response_code($response['ok'] ? 200 : 503);
echo json_encode($response, JSON_UNESCAPED_SLASHES);
