<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$db = getDB();

// تست جداول جدید
echo "=== admin_assignments ===\n";
$rows = $db->query("SELECT * FROM admin_assignments LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
echo count($rows) . " records\n";

echo "\n=== system_managers ===\n";
$rows = $db->query("SELECT sm.*, s.name FROM system_managers sm LEFT JOIN systems s ON s.code=sm.system_code LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo $r['system_code'] . " | " . $r['zone_type'] . " | " . ($r['name'] ?? '?') . " | NC:" . $r['national_code'] . "\n";

echo "\n=== GetRegions(1100) includes province itself? ===\n";
$prefix = substr('1100', 0, -2); // = '11'
$stmt = $db->prepare("SELECT code, name FROM zones WHERE code = :prov OR (code LIKE :prefix AND code NOT LIKE '%00') ORDER BY code LIMIT 5");
$stmt->execute([':prov' => '1100', ':prefix' => $prefix . '%']);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) echo $r['code'] . " => " . $r['name'] . "\n";

echo "\n=== callerCanManageZone test ===\n";
require_once __DIR__ . '/helpers.php';

$superAdmin = ['is_superadmin' => true, 'nc' => '0000000000', 'assignments' => []];
$hqAdmin    = ['is_superadmin' => false, 'nc' => '1111111111', 'assignments' => [['level'=>'headquarter','province_code'=>'','region_code'=>'']]];
$provAdmin  = ['is_superadmin' => false, 'nc' => '2222222222', 'assignments' => [['level'=>'province','province_code'=>'1100','region_code'=>'']]];
$regAdmin   = ['is_superadmin' => false, 'nc' => '3333333333', 'assignments' => [['level'=>'region','province_code'=>'1100','region_code'=>'1101']]];

$tests = [
    ['super → HQ zone',       callerCanManageZone($superAdmin, 'headquarter', '', ''), true],
    ['super → province zone', callerCanManageZone($superAdmin, 'province', '1100', ''), true],
    ['HQ admin → HQ zone',    callerCanManageZone($hqAdmin, 'headquarter', '', ''), true],
    ['HQ admin → prov zone',  callerCanManageZone($hqAdmin, 'province', '1100', ''), false],
    ['prov admin → prov(1100)',callerCanManageZone($provAdmin, 'province', '1100', ''), true],
    ['prov admin → prov(1200)',callerCanManageZone($provAdmin, 'province', '1200', ''), false],
    ['region admin → region', callerCanManageZone($regAdmin, 'region', '1100', '1101'), true],
    ['region admin → wrong',  callerCanManageZone($regAdmin, 'region', '1100', '1102'), false],
];
foreach ($tests as [$label, $result, $expected]) {
    $ok = $result === $expected ? '✓' : '✗';
    echo "$ok $label: " . ($result ? 'true' : 'false') . "\n";
}

echo "\nAll tests done.\n";
