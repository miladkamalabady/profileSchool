<?php
// Run from the server scheduler, never from a browser.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
try {
    $envFile = __DIR__ . '/.env';
    if (is_readable($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $entry) {
            $parts = explode('=', trim($entry), 2);
            if (count($parts) !== 2) continue;
            $key = trim($parts[0]);
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key) && getenv($key) === false) {
                putenv($key . '=' . trim(trim($parts[1]), "\"'"));
            }
        }
    }
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/helpers.php';
    require_once __DIR__ . '/BaleHelper.php';
    $db = getDB();
    $lock = "SHA2(CONCAT(DATABASE(), ':inbox-bale-reminders'), 256)";
    if ((int)$db->query("SELECT GET_LOCK($lock, 0)")->fetchColumn() !== 1) exit;
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS inbox_bale_reminders (
            national_code VARCHAR(10) NOT NULL PRIMARY KEY,
            sent_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // The latest workflow action marks entry into the current step.
        $requests = $db->query("SELECT ar.* FROM access_requests ar
            WHERE ar.status = 'pending'
              AND COALESCE((SELECT MAX(h.created_at) FROM access_request_history h
                WHERE h.request_id = ar.id), ar.created_at) <= NOW() - INTERVAL 24 HOUR
            ORDER BY ar.id")->fetchAll();
        $manager = $db->prepare("SELECT manager_national_code FROM user_managers WHERE national_code = ?");
        $owners = static function(array $req) use ($db, $manager): array {
            $step = (int)$req['current_step'];
            if ($step !== 0) return array_column(accessRequestApprovers($db, $req, $step), 'national_code');
            $manager->execute([$req['requester_national_code']]);
            return array_unique(array_merge([$req['manager_national_code'] ?? ''], $manager->fetchAll(PDO::FETCH_COLUMN)));
        };
        $byUser = [];
        foreach ($requests as $req) {
            foreach ($owners($req) as $nc) {
                if ($nc !== '') $byUser[$nc][] = $req['id'];
            }
        }
        $recent = $db->prepare("SELECT 1 FROM inbox_bale_reminders WHERE national_code = ?
            AND sent_at > UTC_TIMESTAMP() - INTERVAL 24 HOUR");
        $mobile = $db->prepare("SELECT mobile FROM users WHERE national_code = ? LIMIT 1");
        $current = $db->prepare("SELECT ar.* FROM access_requests ar WHERE ar.id = ? AND ar.status = 'pending'
            AND COALESCE((SELECT MAX(h.created_at) FROM access_request_history h
                WHERE h.request_id = ar.id), ar.created_at) <= NOW() - INTERVAL 24 HOUR");
        $save = $db->prepare("INSERT INTO inbox_bale_reminders (national_code, sent_at)
            VALUES (?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE sent_at = UTC_TIMESTAMP()");
        $failed = 0;
        foreach ($byUser as $nc => $ids) {
            $recent->execute([$nc]);
            if ($recent->fetchColumn()) continue;
            $mobile->execute([$nc]);
            $phone = trim((string)$mobile->fetchColumn());
            if ($phone === '') continue;
            // Recheck workflow state and current assignment immediately before sending.
            $count = 0;
            foreach ($ids as $id) {
                $current->execute([$id]);
                $req = $current->fetch();
                if ($req && in_array((string)$nc, array_map('strval', $owners($req)), true)) $count++;
            }
            if (!$count) continue;
            $message = "کاربر گرامی، {$count} درخواست تعیین‌تکلیف‌نشده در کارتابل شما وجود دارد. لطفاً وارد سامانه شده و نسبت به بررسی و تعیین تکلیف آن اقدام فرمایید.";
            if (BaleHelper::send($phone, $message)) {
                $save->execute([$nc]);
            } else {
                $failed++;
            }
        }
    } finally {
        $db->query("SELECT RELEASE_LOCK($lock)");
    }
    if ($failed) { fwrite(STDERR, "Bale reminder delivery failures: $failed\n"); exit(1); }
} catch (Throwable $e) {
    fwrite(STDERR, "Inbox reminder job failed.\n");
    exit(1);
}
