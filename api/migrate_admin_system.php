<?php
require_once __DIR__ . '/db.php';
$db = getDB();

// 1. جدول admin_assignments — سلسله مراتب ادمین
$db->exec("
CREATE TABLE IF NOT EXISTS admin_assignments (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    national_code VARCHAR(10) NOT NULL,
    level         ENUM('headquarter','province','region') NOT NULL,
    province_code VARCHAR(20) NOT NULL DEFAULT '',
    region_code   VARCHAR(20) NOT NULL DEFAULT '',
    assigned_by   VARCHAR(10) NOT NULL DEFAULT '',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_aa (national_code, level, province_code, region_code),
    INDEX idx_nc (national_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
echo "admin_assignments: OK\n";

// 2. جدول system_managers — مدیران پروژه به تفکیک حوزه و استان/منطقه
$db->exec("
CREATE TABLE IF NOT EXISTS system_managers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    system_code   VARCHAR(50)  NOT NULL,
    national_code VARCHAR(10)  NOT NULL,
    zone_type     ENUM('headquarter','province','region') NOT NULL,
    province_code VARCHAR(20)  NOT NULL DEFAULT '',
    region_code   VARCHAR(20)  NOT NULL DEFAULT '',
    UNIQUE KEY uk_sm (system_code, zone_type, province_code, region_code),
    INDEX idx_nc (national_code),
    INDEX idx_sc (system_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
echo "system_managers: OK\n";

// 3. انتقال داده از systems.manager_nc_* به system_managers
$systems = $db->query("SELECT code, manager_nc_headquarter, manager_nc_province, manager_nc_region FROM systems")->fetchAll(PDO::FETCH_ASSOC);
$stmt    = $db->prepare("INSERT IGNORE INTO system_managers (system_code, national_code, zone_type, province_code, region_code) VALUES (:sc, :nc, :zt, '', '')");
$count   = 0;
foreach ($systems as $s) {
    $map = ['headquarter' => 'manager_nc_headquarter', 'province' => 'manager_nc_province', 'region' => 'manager_nc_region'];
    foreach ($map as $zt => $col) {
        if (!empty($s[$col])) {
            $stmt->execute([':sc' => $s['code'], ':nc' => $s[$col], ':zt' => $zt]);
            $count++;
        }
    }
}
echo "Migrated $count PM records to system_managers\n";
echo "Done.\n";
