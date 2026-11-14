<?php
// Never expose legacy/bootstrap/diagnostic scripts via HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
$db = getDB();

echo "Distinct provinces:\n";
$rows = $db->query("SELECT DISTINCT province FROM users WHERE province IS NOT NULL AND province != '' ORDER BY province")->fetchAll(PDO::FETCH_COLUMN);
foreach ($rows as $r) echo "  '$r'\n";

echo "\nDistinct regions:\n";
$rows = $db->query("SELECT DISTINCT region FROM users WHERE region IS NOT NULL AND region != '' ORDER BY region")->fetchAll(PDO::FETCH_COLUMN);
foreach ($rows as $r) echo "  '$r'\n";

echo "\nSample users:\n";
$rows = $db->query("SELECT national_code, first_name, province, region FROM users LIMIT 5")->fetchAll();
foreach ($rows as $r) echo "  {$r['first_name']}: province='{$r['province']}' region='{$r['region']}'\n";
