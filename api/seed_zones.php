<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
$db = getDB();

$csv = __DIR__ . '/zones.csv';
if (!file_exists($csv)) {
    die("zones.csv not found\n");
}

$db->exec("DELETE FROM zones");

$stmt = $db->prepare("INSERT IGNORE INTO zones (code, name) VALUES (:code, :name)");

$handle = fopen($csv, 'r');
$header = true;
$count  = 0;
$skipped = 0;

while (($row = fgetcsv($handle)) !== false) {
    if ($header) { $header = false; continue; }

    // handle BOM on first row
    $code = trim(str_replace("\xEF\xBB\xBF", '', $row[0]));
    $name = isset($row[2]) ? trim($row[2]) : '';

    if ($code === '' || $name === '') { $skipped++; continue; }

    $stmt->bindValue(':code', $code);
    $stmt->bindValue(':name', $name);
    $stmt->execute();
    $count++;
}

fclose($handle);

echo "Done. Inserted: $count, Skipped (empty): $skipped\n";

// Verify
$provinces = $db->query("SELECT COUNT(*) FROM zones WHERE code LIKE '%00'")->fetchColumn();
$regions   = $db->query("SELECT COUNT(*) FROM zones WHERE code NOT LIKE '%00'")->fetchColumn();
echo "Provinces (code ends in 00): $provinces\n";
echo "Regions: $regions\n";
