<?php
require_once 'config.php';
require_once 'classes/Database.php';

echo "Testing database connection...\n";
echo "DB_HOST: " . DB_HOST . "\n";

try {
    Database::getInstance();
    echo "✓ Database connection successful!\n";
} catch (Exception $e) {
    echo "✗ Connection failed: " . $e->getMessage() . "\n";
}
?>
