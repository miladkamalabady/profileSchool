<?php
// Never expose legacy/bootstrap/diagnostic scripts via HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
$db = getDB();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "Tables:\n";
foreach ($tables as $t) echo "  - $t\n";

// Check users table columns
echo "\nUsers columns:\n";
$cols = $db->query('SHOW COLUMNS FROM users')->fetchAll();
foreach ($cols as $c) echo "  - {$c['Field']} ({$c['Type']})\n";
