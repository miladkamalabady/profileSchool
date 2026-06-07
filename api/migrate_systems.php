<?php

require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS systems (
        id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code       VARCHAR(20)  NOT NULL UNIQUE  COMMENT 'کد یکتای سامانه',
        name       VARCHAR(200) NOT NULL          COMMENT 'عنوان سامانه',
        gateway    VARCHAR(500) DEFAULT NULL      COMMENT 'آدرس درگاه ورود',
        is_active  TINYINT(1)  NOT NULL DEFAULT 1,
        created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$db->exec("
    CREATE TABLE IF NOT EXISTS system_roles (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        system_code VARCHAR(20)  NOT NULL          COMMENT 'کد سامانه',
        role_name   VARCHAR(200) NOT NULL          COMMENT 'عنوان نقش',
        is_active   TINYINT(1)  NOT NULL DEFAULT 1,
        created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_system_code (system_code),
        FOREIGN KEY (system_code) REFERENCES systems(code) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// داده‌های اولیه
$systems = [
    ['SYS001', 'سامانه جامع مدارس',      'https://schools.medu.ir'],
    ['SYS002', 'سامانه حضور و غیاب',     'https://attendance.medu.ir'],
    ['SYS003', 'سامانه پرتال آموزشی',    'https://portal.medu.ir'],
    ['SYS004', 'سامانه مالی و اداری',    'https://finance.medu.ir'],
    ['SYS005', 'سامانه ارزیابی عملکرد',  'https://evaluation.medu.ir'],
];

$roles = [
    ['SYS001', 'کاربر عادی'],
    ['SYS001', 'مدیر مدرسه'],
    ['SYS001', 'کارشناس آموزشی'],
    ['SYS001', 'ناظر'],
    ['SYS002', 'اپراتور ثبت حضور'],
    ['SYS002', 'مدیر واحد'],
    ['SYS002', 'گزارش‌گیر'],
    ['SYS003', 'دانش‌آموز'],
    ['SYS003', 'معلم'],
    ['SYS003', 'مدیر محتوا'],
    ['SYS003', 'ادمین پرتال'],
    ['SYS004', 'حسابدار'],
    ['SYS004', 'مدیر مالی'],
    ['SYS004', 'ناظر مالی'],
    ['SYS005', 'ارزیاب'],
    ['SYS005', 'مدیر ارزیابی'],
    ['SYS005', 'کارشناس'],
];

$stmtSys = $db->prepare("INSERT IGNORE INTO systems (code, name, gateway) VALUES (:code, :name, :gateway)");
foreach ($systems as [$code, $name, $gateway]) {
    $stmtSys->execute([':code' => $code, ':name' => $name, ':gateway' => $gateway]);
}

$stmtRole = $db->prepare("INSERT IGNORE INTO system_roles (system_code, role_name) VALUES (:sc, :rn)");
foreach ($roles as [$sc, $rn]) {
    $stmtRole->execute([':sc' => $sc, ':rn' => $rn]);
}

echo "جداول systems و system_roles ایجاد و داده‌های اولیه درج شدند.\n";
