<?php
/**
 * migrate_request_history.php
 * اجرا: http://localhost/apiherasat/migrate_request_history.php
 */

require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS access_request_history (
        id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        request_id              INT UNSIGNED NOT NULL,
        step                    TINYINT UNSIGNED NOT NULL COMMENT '0=مدیر مستقیم 1=مدیر پروژه 2=حراست',
        role_name               VARCHAR(100)  NOT NULL DEFAULT '',
        approver_national_code  VARCHAR(10)   NOT NULL DEFAULT '',
        approver_name           VARCHAR(200)  NOT NULL DEFAULT '',
        action                  ENUM('approved','rejected','returned') NOT NULL,
        comment                 TEXT,
        created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_request (request_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      COMMENT='تاریخچه بررسی درخواست‌های دسترسی'
");

echo "جدول access_request_history ساخته شد.\n";
