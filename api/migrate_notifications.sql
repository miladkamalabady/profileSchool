-- ============================================================
-- migrate_notifications.sql — جدول قالب‌های اطلاع‌رسانی بله
-- اجرا روی دیتابیس herasat در phpMyAdmin یا MySQL CLI
-- ============================================================

CREATE TABLE IF NOT EXISTS notification_templates (
    id         INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50)   NOT NULL UNIQUE COMMENT 'کلید رویداد',
    title      VARCHAR(150)  NOT NULL DEFAULT '' COMMENT 'عنوان نمایشی برای ادمین',
    body       TEXT          NOT NULL DEFAULT '' COMMENT 'متن پیام',
    is_active  TINYINT(1)    NOT NULL DEFAULT 1  COMMENT 'فعال/غیرفعال',
    updated_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- متغیرهای قابل استفاده در متن: {requester_name} {letter_number} {subject} {system_title} {actor_name}

INSERT INTO notification_templates (event_type, title, body, is_active) VALUES
('submit_manager',  'ثبت درخواست — به مدیر بالادستی',
 'درخواست دسترسی جدیدی از {requester_name} برای سامانه {system_title} ثبت شده است.\nشماره درخواست: {letter_number}',
 1),
('submit_confirm',  'ثبت درخواست — تأییدیه به درخواست‌دهنده',
 'درخواست دسترسی شما برای سامانه {system_title} با شماره {letter_number} با موفقیت ثبت گردید.',
 1),
('approved_step',   'تأیید مرحله‌ای — به درخواست‌دهنده',
 'درخواست شما با شماره {letter_number} توسط {actor_name} تأیید شد و به مرحله بعد ارجاع گردید.',
 1),
('approved_next',   'تأیید مرحله‌ای — به مرحله بعد',
 'درخواست دسترسی از {requester_name} برای سامانه {system_title} توسط {actor_name} تأیید شد و برای بررسی در کارتابل شما قرار گرفت.\nشماره: {letter_number}',
 1),
('approved_final',  'تأیید نهایی — به درخواست‌دهنده',
 'تبریک! درخواست دسترسی شما برای سامانه {system_title} با شماره {letter_number} نهایی تأیید شد.',
 1),
('rejected',        'رد شدن — به درخواست‌دهنده',
 'متأسفانه درخواست دسترسی شما برای سامانه {system_title} با شماره {letter_number} توسط {actor_name} رد شد.',
 1),
('returned',        'برگشت — به درخواست‌دهنده',
 'درخواست دسترسی شما برای سامانه {system_title} با شماره {letter_number} توسط {actor_name} برگشت خورد.',
 1),
('returned_prev',   'برگشت — به مرحله قبل',
 'درخواست دسترسی از {requester_name} با شماره {letter_number} توسط {actor_name} برگشت داده شد و مجدداً در کارتابل شما قرار گرفت.',
 1)
ON DUPLICATE KEY UPDATE title = VALUES(title);
