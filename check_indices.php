<?php
require_once 'config.php';
require_once 'classes/Database.php';

$db = Database::getInstance();

echo "<h2>Products Table Unique Constraints</h2>";

$indices = $db->fetchAll("SHOW INDEX FROM products");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Column</th><th>Unique</th><th>Seq</th></tr>";
foreach ($indices as $idx) {
    echo "<tr>";
    echo "<td><strong>{$idx['Column_name']}</strong></td>";
    echo "<td>" . ($idx['Non_unique'] == 0 ? 'YES (UNIQUE)' : 'NO') . "</td>";
    echo "<td>{$idx['Seq_in_index']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Problem: Empty String Values</h3>";
echo "Fields with UNIQUE constraint that accept empty strings:<br>";
echo "- barcode: UNIQUE (empty string submitted as '')<br>";
echo "- rfid_tag: UNIQUE (empty string submitted as '')<br>";
echo "- sku: UNIQUE (always has value)<br><br>";

echo "When multiple products have empty '' for barcode or rfid_tag,<br>";
echo "MySQL treats them as duplicates and violates UNIQUE constraint.<br><br>";

echo "<h3>Solution</h3>";
echo "Convert empty strings to NULL for optional UNIQUE fields:<br>";
echo "- barcode<br>";
echo "- rfid_tag<br>";

?>
