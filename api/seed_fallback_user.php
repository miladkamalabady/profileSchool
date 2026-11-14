<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }


require_once __DIR__ . '/db.php';

$db = getDB();

$nc = '0534921973';

$stmt = $db->prepare("SELECT id FROM users WHERE national_code = :nc LIMIT 1");
$stmt->execute([':nc' => $nc]);
$existing = $stmt->fetch();

if ($existing) {
    echo "کاربر از قبل موجود است (id=" . $existing['id'] . ")\n";
} else {
    $db->prepare("
        INSERT INTO users (national_code, first_name, last_name, position, personnel_code, province, region, mobile, token, last_login)
        VALUES (:nc, :fn, :ln, :pos, :pc, :prov, :reg, :mob, NULL, NOW())
    ")->execute([
        ':nc'   => $nc,
        ':fn'   => 'کاربر',
        ':ln'   => 'پیش‌فرض',
        ':pos'  => 'کارشناس',
        ':pc'   => '12345',
        ':prov' => 'تهران',
        ':reg'  => 'منطقه ۱',
        ':mob'  => '09100000000',
    ]);
    echo "کاربر پیش‌فرض با موفقیت ثبت شد.\n";
}
