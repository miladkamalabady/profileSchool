<?php
require_once __DIR__ . '/db.php';
$db = getDB();

$cols = $db->query("SHOW COLUMNS FROM security_officers LIKE 'province'")->fetchAll();
if (empty($cols)) {
    $db->exec("ALTER TABLE security_officers
        DROP INDEX zone_type,
        ADD COLUMN province VARCHAR(100) NOT NULL DEFAULT '' AFTER zone_type,
        ADD COLUMN region   VARCHAR(100) NOT NULL DEFAULT '' AFTER province,
        ADD UNIQUE KEY uk_so (zone_type, province, region)
    ");
    echo "migration done\n";
} else {
    echo "already done\n";
}
