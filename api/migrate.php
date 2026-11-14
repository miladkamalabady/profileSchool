<?php
// Never expose legacy/bootstrap/diagnostic scripts via HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }


require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS users (
        id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        national_code   VARCHAR(10)  NOT NULL UNIQUE  COMMENT 'کدملی',
        first_name      VARCHAR(100) NOT NULL          COMMENT 'نام',
        last_name       VARCHAR(100) NOT NULL          COMMENT 'نام خانوادگی',
        position        VARCHAR(200) DEFAULT NULL      COMMENT 'پست سازمانی',
        personnel_code  VARCHAR(50)  DEFAULT NULL      COMMENT 'کدپرسنلی',
        province        VARCHAR(100) DEFAULT NULL      COMMENT 'استان',
        region          VARCHAR(100) DEFAULT NULL      COMMENT 'منطقه',
        mobile          VARCHAR(15)  DEFAULT NULL      COMMENT 'موبایل',
        token           VARCHAR(64)  DEFAULT NULL      COMMENT 'توکن جلسه',
        last_login      DATETIME     DEFAULT NULL,
        created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_token (token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "جدول users در دیتابیس herasat ایجاد شد.\n";
