<?php
require_once __DIR__ . '/db.php';

$db = getDB();
$col = $db->query("SHOW COLUMNS FROM access_requests LIKE 'requester_unit_des'")->fetch();
if (!$col) {
    $db->exec("ALTER TABLE access_requests ADD COLUMN requester_unit_des VARCHAR(300) NOT NULL DEFAULT '' AFTER requester_region");
    echo "requester_unit_des added.\n";
} else {
    echo "requester_unit_des already exists.\n";
}
