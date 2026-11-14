<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

/**
 * seed_managers.php
 * اجرا: http://localhost/apiherasat/seed_managers.php
 * داده تستی برای جدول user_managers اضافه می‌کند
 */

require_once __DIR__ . '/db.php';

$db = getDB();

// ابتدا بررسی کن آیا کاربر مدیر در users هست
// اگر نیست ابتدا اضافه‌اش کن
$managerId = '0534921974'; // کدملی مدیر تستی (یک عدد بالاتر از کاربر)
$userId    = '0534921973'; // کاربری که می‌خواد مدیرش رو بده

// اضافه کردن کاربر مدیر اگر وجود نداشت
$stmt = $db->prepare("SELECT id FROM users WHERE national_code = :nc LIMIT 1");
$stmt->execute([':nc' => $managerId]);
if (!$stmt->fetch()) {
    $db->prepare("
        INSERT INTO users (national_code, first_name, last_name, position, personnel_code, province, region, mobile, token, last_login)
        VALUES (:nc, :fn, :ln, :pos, :pc, :prov, :reg, :mob, :token, NOW())
    ")->execute([
        ':nc'    => $managerId,
        ':fn'    => 'احمد',
        ':ln'    => 'مدیری',
        ':pos'   => 'مدیر واحد',
        ':pc'    => 'M001',
        ':prov'  => 'تهران',
        ':reg'   => 'منطقه ۱',
        ':mob'   => '09120000002',
        ':token' => bin2hex(random_bytes(16)),
    ]);
    echo "کاربر مدیر (کدملی: $managerId) اضافه شد.\n";
} else {
    echo "کاربر مدیر (کدملی: $managerId) از قبل وجود دارد.\n";
}

// ثبت رابطه: کاربر 0534921973 → مدیر 0534921974
$db->prepare("
    INSERT INTO user_managers (national_code, manager_national_code)
    VALUES (:nc, :mnc)
    ON DUPLICATE KEY UPDATE manager_national_code = :mnc2
")->execute([
    ':nc'   => $userId,
    ':mnc'  => $managerId,
    ':mnc2' => $managerId,
]);
echo "رابطه مدیریت ثبت شد: $userId → $managerId\n";

// ثبت رابطه برای کاربر 4269875895 اگر وجود داشت
$stmt = $db->prepare("SELECT id FROM users WHERE national_code = :nc LIMIT 1");
$stmt->execute([':nc' => '4269875895']);
if ($stmt->fetch()) {
    $db->prepare("
        INSERT INTO user_managers (national_code, manager_national_code)
        VALUES (:nc, :mnc)
        ON DUPLICATE KEY UPDATE manager_national_code = :mnc2
    ")->execute([
        ':nc'   => '4269875895',
        ':mnc'  => $managerId,
        ':mnc2' => $managerId,
    ]);
    echo "رابطه مدیریت ثبت شد: 4269875895 → $managerId\n";
}

echo "\nوضعیت جدول user_managers:\n";
$rows = $db->query("SELECT * FROM user_managers")->fetchAll();
foreach ($rows as $r) {
    echo "  {$r['national_code']} → {$r['manager_national_code']}\n";
}
