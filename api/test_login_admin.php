<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

// شبیه‌سازی منطق getByNationalCode برای تست is_any_admin
require_once __DIR__ . '/db.php';
$db = getDB();

// یک کاربر معمولی
$nc = '2222222222'; // NC از system_managers که قبلاً داشتیم
$u = $db->prepare("SELECT national_code, is_admin FROM users WHERE national_code = :nc LIMIT 1");
$u->execute([':nc' => $nc]);
$user = $u->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User $nc not found in DB\n";
} else {
    $aStmt = $db->prepare("SELECT COUNT(*) FROM admin_assignments WHERE national_code = :nc");
    $aStmt->execute([':nc' => $nc]);
    $hasAdminAssignment = (int)$aStmt->fetchColumn() > 0;
    $isAnyAdmin = (bool)$user['is_admin'] || $hasAdminAssignment;
    echo "NC: $nc\n";
    echo "is_admin (DB): " . ($user['is_admin'] ? 'true' : 'false') . "\n";
    echo "has admin_assignment: " . ($hasAdminAssignment ? 'true' : 'false') . "\n";
    echo "is_any_admin (result): " . ($isAnyAdmin ? 'true' : 'false') . "\n";
}

// تست با سوپر ادمین
echo "\n--- Super admin test ---\n";
$su = $db->query("SELECT national_code, is_admin FROM users WHERE is_admin = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($su) {
    echo "Super admin NC: " . $su['national_code'] . " → is_any_admin: true\n";
} else {
    echo "No super admin in DB\n";
}

// تست با یک ادمین استانی که در admin_assignments هست
echo "\n--- Admin assignments table ---\n";
$rows = $db->query("SELECT national_code, level, province_code, region_code FROM admin_assignments LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
if (count($rows)) {
    foreach ($rows as $r) echo $r['national_code'] . " | " . $r['level'] . " | " . $r['province_code'] . "\n";
} else {
    echo "(empty — assign an admin via the panel to test)\n";
}
