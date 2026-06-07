<?php

require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS user_managers (
        id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        national_code        VARCHAR(10) NOT NULL COMMENT 'کدملی کاربر',
        manager_national_code VARCHAR(10) NOT NULL COMMENT 'کدملی مدیر بالادستی',
        created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_national_code (national_code),
        KEY idx_manager (manager_national_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      COMMENT='نگاشت کاربر به مدیر بالادستی';
");

echo "جدول user_managers ساخته شد.\n";
