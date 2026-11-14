<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require __DIR__ . '/db.php';
$db = getDB();

echo "=== Provinces (10 samples) ===\n";
$prov = $db->query("SELECT code, name FROM zones WHERE code LIKE '%00' ORDER BY name LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
foreach ($prov as $p) echo $p['code'] . ' => ' . $p['name'] . "\n";

echo "\n=== Regions of Tehran (1100, prefix=11) ===\n";
$stmt = $db->prepare("SELECT code, name FROM zones WHERE code NOT LIKE '%00' AND code LIKE :prefix ORDER BY code LIMIT 10");
$stmt->execute([':prefix' => '11%']);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) echo $r['code'] . ' => ' . $r['name'] . "\n";

echo "\nDone.\n";
