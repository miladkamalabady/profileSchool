<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
$db = getDB();
$nc = '4269875895';

$stmt = $db->prepare("SELECT id FROM users WHERE national_code = :nc");
$stmt->execute([':nc' => $nc]);
if ($stmt->fetch()) {
    echo "کاربر از قبل موجود است.\n";
    exit;
}

$db->prepare("
    INSERT INTO users (national_code, first_name, last_name, position, personnel_code, province, region, mobile, token, last_login)
    VALUES (:nc, :fn, :ln, :pos, :pc, :prov, :reg, :mob, NULL, NOW())
")->execute([
    ':nc'   => $nc,
    ':fn'   => 'کاربر',
    ':ln'   => 'تست',
    ':pos'  => 'کارشناس',
    ':pc'   => '00001',
    ':prov' => 'تهران',
    ':reg'  => 'منطقه ۱',
    ':mob'  => '09100000001',
]);

echo "کاربر با کدملی {$nc} ثبت شد.\n";
