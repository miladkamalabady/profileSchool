<?php
require_once __DIR__ . '/db.php';
$db = getDB();

$queries = [
    "ALTER TABLE users
        ADD COLUMN province_code VARCHAR(20) NOT NULL DEFAULT '' AFTER region,
        ADD COLUMN region_code   VARCHAR(20) NOT NULL DEFAULT '' AFTER province_code",
];

foreach ($queries as $q) {
    try {
        $db->exec($q);
        echo "OK: $q\n";
    } catch (PDOException $e) {
        echo "SKIP (already exists?): " . $e->getMessage() . "\n";
    }
}
echo "Done.\n";
