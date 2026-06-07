<?php
/**
 * migrate_add_cancelled.php
 * اجرا: http://localhost/apiherasat/migrate_add_cancelled.php
 * وضعیت 'cancelled' را به جدول access_requests اضافه می‌کند
 */

require_once __DIR__ . '/db.php';

getDB()->exec("
    ALTER TABLE access_requests
    MODIFY COLUMN status
        ENUM('pending','approved','rejected','returned','cancelled')
        NOT NULL DEFAULT 'pending'
");

echo "ستون status بروزرسانی شد (اضافه شدن cancelled).\n";
