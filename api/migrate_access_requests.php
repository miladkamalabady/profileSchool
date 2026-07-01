<?php
/**
 * migrate_access_requests.php
 * اجرا: http://localhost/apiherasat/migrate_access_requests.php
 */

require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS access_requests (
        id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        letter_number           VARCHAR(20)  NOT NULL COMMENT 'شماره فرم',
        letter_date             VARCHAR(10)  NOT NULL COMMENT 'تاریخ نامه (شمسی)',
        subject                 ENUM('hardware','software') NOT NULL COMMENT 'موضوع فرم',
        classification_level    ENUM('confidential','topSecret') NOT NULL COMMENT 'سطح طبقه‌بندی',
        access_zone             ENUM('region','province','headquarter') NOT NULL COMMENT 'حوزه دسترسی',
        access_level            ENUM('user','admin') NOT NULL COMMENT 'سطح دسترسی',
        system_code             VARCHAR(50)  NOT NULL COMMENT 'کد سامانه',
        system_title            VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'عنوان سامانه',
        access_role             VARCHAR(200) NOT NULL COMMENT 'نقش دسترسی',
        entry_gateway           VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'درگاه ورود',
        username                VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'نام کاربری',

        requester_national_code VARCHAR(10)  NOT NULL COMMENT 'کدملی درخواست‌دهنده',
        requester_full_name     VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'نام درخواست‌دهنده',
        requester_personnel_code VARCHAR(50) NOT NULL DEFAULT '',
        requester_position      VARCHAR(200) NOT NULL DEFAULT '',
        requester_province      VARCHAR(100) NOT NULL DEFAULT '',
        requester_region        VARCHAR(100) NOT NULL DEFAULT '',
        requester_unit_des      VARCHAR(300) NOT NULL DEFAULT '',
        requester_mobile        VARCHAR(15)  NOT NULL DEFAULT '',

        manager_national_code   VARCHAR(10)  NOT NULL DEFAULT '' COMMENT 'کدملی مدیر بالادستی',
        manager_full_name       VARCHAR(200) NOT NULL DEFAULT '',
        manager_position        VARCHAR(200) NOT NULL DEFAULT '',

        status                  ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        current_step            TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=مدیر مستقیم 1=مدیر پروژه 2=حراست',

        created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

        INDEX idx_requester (requester_national_code),
        INDEX idx_status    (status, current_step)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      COMMENT='درخواست‌های دسترسی'
");

echo "جدول access_requests ساخته شد.\n";
