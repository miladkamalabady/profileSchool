-- ============================================================
-- migrate_all.sql  —  اجرای تمام migration های سیستم حراست
-- اجرا در phpMyAdmin یا MySQL CLI روی دیتابیس herasat
-- ============================================================

-- ۱. جدول درخواست‌های دسترسی
CREATE TABLE IF NOT EXISTS access_requests (
    id                       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    letter_number            VARCHAR(20)   NOT NULL DEFAULT '' COMMENT 'شماره فرم',
    letter_date              VARCHAR(10)   NOT NULL DEFAULT '' COMMENT 'تاریخ نامه (شمسی)',
    subject                  ENUM('hardware','software') NOT NULL COMMENT 'موضوع فرم',
    classification_level     ENUM('confidential','topSecret') NOT NULL COMMENT 'سطح طبقه‌بندی',
    access_zone              ENUM('region','province','headquarter') NOT NULL COMMENT 'حوزه دسترسی',
    access_level             ENUM('user','admin') NOT NULL COMMENT 'سطح دسترسی',
    system_code              VARCHAR(50)   NOT NULL COMMENT 'کد سامانه',
    system_title             VARCHAR(200)  NOT NULL DEFAULT '' COMMENT 'عنوان سامانه',
    access_role              VARCHAR(200)  NOT NULL DEFAULT '' COMMENT 'نقش دسترسی',
    entry_gateway            VARCHAR(500)  NOT NULL DEFAULT '' COMMENT 'درگاه ورود',
    username                 VARCHAR(200)  NOT NULL DEFAULT '' COMMENT 'نام کاربری',
    requester_national_code  VARCHAR(10)   NOT NULL COMMENT 'کدملی درخواست‌دهنده',
    requester_full_name      VARCHAR(200)  NOT NULL DEFAULT '' COMMENT 'نام درخواست‌دهنده',
    requester_personnel_code VARCHAR(50)   NOT NULL DEFAULT '',
    requester_position       VARCHAR(200)  NOT NULL DEFAULT '',
    requester_province       VARCHAR(100)  NOT NULL DEFAULT '',
    requester_region         VARCHAR(100)  NOT NULL DEFAULT '',
    requester_unit_des       VARCHAR(300)  NOT NULL DEFAULT '',
    requester_mobile         VARCHAR(15)   NOT NULL DEFAULT '',
    manager_national_code    VARCHAR(10)   NOT NULL DEFAULT '' COMMENT 'کدملی مدیر بالادستی',
    manager_full_name        VARCHAR(200)  NOT NULL DEFAULT '',
    manager_position         VARCHAR(200)  NOT NULL DEFAULT '',
    status                   ENUM('pending','approved','rejected','returned','cancelled')
                             NOT NULL DEFAULT 'pending',
    current_step             TINYINT UNSIGNED NOT NULL DEFAULT 0
                             COMMENT '0=مدیر مستقیم  1=مدیر پروژه  2=حراست',
    created_at               TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at               TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_requester (requester_national_code),
    INDEX idx_status    (status, current_step)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='درخواست‌های دسترسی';

-- ۲. جدول تاریخچه بررسی
CREATE TABLE IF NOT EXISTS access_request_history (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id             INT UNSIGNED NOT NULL,
    step                   TINYINT UNSIGNED NOT NULL
                           COMMENT '0=مدیر مستقیم  1=مدیر پروژه  2=حراست',
    role_name              VARCHAR(100)  NOT NULL DEFAULT '',
    approver_national_code VARCHAR(10)   NOT NULL DEFAULT '',
    approver_name          VARCHAR(200)  NOT NULL DEFAULT '',
    action                 ENUM('approved','rejected','returned') NOT NULL,
    comment                TEXT,
    created_at             TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_request          (request_id),
    INDEX idx_approver_nc      (approver_national_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='تاریخچه بررسی درخواست‌های دسترسی';

-- ۳. جدول نگاشت کاربر به مدیر بالادستی
CREATE TABLE IF NOT EXISTS user_managers (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    national_code         VARCHAR(10) NOT NULL COMMENT 'کدملی کاربر',
    manager_national_code VARCHAR(10) NOT NULL COMMENT 'کدملی مدیر بالادستی',
    created_at            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_national_code (national_code),
    KEY        idx_manager      (manager_national_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='نگاشت کاربر به مدیر بالادستی';

-- ۴. اضافه کردن ستون‌های مدیر پروژه به جدول systems (در صورتی که نباشند)
ALTER TABLE systems
    ADD COLUMN manager_nc_region      VARCHAR(10) DEFAULT NULL
        COMMENT 'کدملی مدیر پروژه - منطقه',
    ADD COLUMN manager_nc_province    VARCHAR(10) DEFAULT NULL
        COMMENT 'کدملی مدیر پروژه - استان',
    ADD COLUMN manager_nc_headquarter VARCHAR(10) DEFAULT NULL
        COMMENT 'کدملی مدیر پروژه - ستاد';

-- ۵. جدول مسئولین حراست
CREATE TABLE IF NOT EXISTS security_officers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_type     ENUM('region','province','headquarter') NOT NULL UNIQUE
                  COMMENT 'نوع حوزه',
    national_code VARCHAR(10) NOT NULL COMMENT 'کدملی مسئول حراست',
    full_name     VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'نام مسئول حراست',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='مسئولین حراست به تفکیک حوزه';

-- ۶. اضافه کردن ستون is_admin به جدول users
ALTER TABLE users
    ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0
        COMMENT 'آیا کاربر ادمین سامانه است';

-- ۷. جدول نقش‌های سامانه (لیست نقش‌هایی که هر سامانه دارد)
CREATE TABLE IF NOT EXISTS system_roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    system_code VARCHAR(50)  NOT NULL COMMENT 'کد سامانه',
    role_name   VARCHAR(200) NOT NULL COMMENT 'نام نقش',
    is_active   TINYINT(1)  NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_system_code (system_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='نقش‌های سامانه‌ها';
