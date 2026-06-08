<?php
require_once __DIR__ . '/db.php';
$db = getDB();

// پاک‌سازی "اداری کل" از نام استان‌ها
foreach ([' .اداری کل', '.اداری کل', ' اداری کل', 'اداری کل ', 'اداری کل'] as $s) {
    $db->prepare("UPDATE zones SET name = TRIM(REPLACE(name, :s, '')) WHERE code LIKE '%00'")->execute([':s' => $s]);
}
// حذف پیشوند "سازمان "
$db->exec("UPDATE zones SET name = TRIM(REPLACE(name, 'سازمان ', '')) WHERE code LIKE '%00'");
// حذف "آموزش وپرورش استان " و "استان "
$db->exec("UPDATE zones SET name = TRIM(REPLACE(name, 'آموزش وپرورش استان ', '')) WHERE code LIKE '%00'");
$db->exec("UPDATE zones SET name = TRIM(REPLACE(name, 'استان ', '')) WHERE code LIKE '%00'");
// حذف "0اداری کل" (در رشت)
$db->exec("UPDATE zones SET name = TRIM(REPLACE(name, '0اداری کل', '')) WHERE code LIKE '%00'");

echo "Removed اداری کل variations\n";

// اصلاح موارد خاص
$fixes = [
    '1000' => 'ستاد مرکزی',
    '1200' => 'شهرستان‌های تهران',
    '1430' => 'سازمان پژوهش و برنامه‌ریزی',
    '1700' => 'اصفهان',
    '2400' => 'البرز',
    '2700' => 'گلستان',
    '3400' => 'ایلام',
    '4600' => 'قزوین',
    '6000' => 'سمنان',
    '6100' => 'شاهرود',
    '9400' => 'مدارس خارج کشور',
    '9500' => 'استعدادهای درخشان',
    '9600' => 'نهضت سوادآموزی',
    '9700' => 'آموزش و پرورش استثنایی',
];
$stmt = $db->prepare("UPDATE zones SET name = :name WHERE code = :code");
foreach ($fixes as $code => $name) {
    $stmt->execute([':code' => $code, ':name' => $name]);
    echo "Fixed $code => $name\n";
}

// نمایش نتیجه نهایی
echo "\n=== Province names after cleanup ===\n";
$rows = $db->query("SELECT code, name FROM zones WHERE code LIKE '%00' ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo $r['code'] . " => " . ($r['name'] ?: '(EMPTY)') . "\n";
}
