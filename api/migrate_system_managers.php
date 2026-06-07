<?php

require_once __DIR__ . '/db.php';

$db = getDB();

$existing = $db->query("SHOW COLUMNS FROM systems LIKE 'manager_nc_region'")->fetch();

if ($existing) {
    echo "ستون‌ها از قبل موجودند.\n";
    exit;
}

$db->exec("
    ALTER TABLE systems
        ADD COLUMN manager_nc_region      VARCHAR(10) DEFAULT NULL COMMENT 'کدملی مدیر پروژه - منطقه',
        ADD COLUMN manager_nc_province    VARCHAR(10) DEFAULT NULL COMMENT 'کدملی مدیر پروژه - استان',
        ADD COLUMN manager_nc_headquarter VARCHAR(10) DEFAULT NULL COMMENT 'کدملی مدیر پروژه - ستاد'
");

echo "ستون‌های مدیر پروژه به جدول systems اضافه شدند.\n";
