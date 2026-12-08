<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../BaleHelper.php';

class NotificationController {

    private function ensureTable(): void {
        getDB()->exec("
            CREATE TABLE IF NOT EXISTS notification_settings (
                `key`       VARCHAR(100) NOT NULL PRIMARY KEY,
                `value`     TEXT,
                updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /** GET /Notification/GetSettings */
    public function getSettings(): void {
        requireMethod('GET');
        requireAdmin();
        $this->ensureTable();

        $stmt     = getDB()->query("SELECT `key`, `value` FROM notification_settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        jsonResponse(['status' => true, 'settings' => $settings]);
    }

    /** POST /Notification/SaveSettings */
    public function saveSettings(): void {
        requireMethod('POST');
        requireAdmin();
        $this->ensureTable();

        $b = getRequestBody();
        $allowed = [
            'bale_token',
            'tpl_submit_requester',
            'tpl_submit_manager',
            'tpl_approved_step',
            'tpl_approved_final',
            'tpl_rejected',
            'tpl_returned',
        ];

        $stmt = getDB()->prepare(
            "INSERT INTO notification_settings (`key`,`value`) VALUES (:k,:v)
             ON DUPLICATE KEY UPDATE `value`=:v2"
        );
        foreach ($allowed as $key) {
            if (array_key_exists($key, $b)) {
                $stmt->execute([':k' => $key, ':v' => $b[$key], ':v2' => $b[$key]]);
            }
        }

        jsonResponse(['status' => true, 'message' => 'تنظیمات با موفقیت ذخیره شد']);
    }

    /** POST /Notification/FetchToken  —  دریافت توکن از سرور بله */
    public function fetchToken(): void {
        requireMethod('POST');
        requireAdmin();
        $this->ensureTable();

        $token = BaleHelper::fetchAndStoreToken();
        if (!$token) {
            errorResponse('دریافت توکن ناموفق بود. آدرس، نام کاربری و رمز را بررسی کنید.');
        }

        jsonResponse(['status' => true, 'token' => $token, 'message' => 'توکن دریافت شد']);
    }

    /** POST /Notification/PanelReminder */
    public function panelReminder(): void {
        requireMethod('POST');
        $user = requireAuth();
        $phone = trim($user['mobile'] ?? '');
        $sent = $phone !== '' && $this->sendPanelReminder($user['national_code'], $phone);

        jsonResponse(['status' => true, 'sent' => $sent]);
    }

    private function sendPanelReminder(string $nationalCode, string $phone): bool {
        $db = getDB();
        // Keep concurrent requests (including multiple tabs) from sending together.
        $lockName = "SHA2(CONCAT(DATABASE(), ':panel-reminder:', :nc), 256)";
        $lock = $db->prepare("SELECT GET_LOCK($lockName, 0)");
        $lock->execute([':nc' => $nationalCode]);
        if ((int)$lock->fetchColumn() !== 1) return false;

        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS panel_bale_reminders (
                    national_code VARCHAR(10) NOT NULL PRIMARY KEY,
                    sent_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $recent = $db->prepare("
                SELECT 1 FROM panel_bale_reminders
                WHERE national_code = :nc AND sent_at > UTC_TIMESTAMP() - INTERVAL 24 HOUR
            ");
            $recent->execute([':nc' => $nationalCode]);
            if ($recent->fetchColumn()) return false;

            $this->ensureTable();
            $message = 'یادآوری سامانه درخواست دسترسی: لطفاً وضعیت درخواست‌های خود را در پنل بررسی کنید.';
            if (!BaleHelper::send($phone, $message)) return false;

            $save = $db->prepare("
                INSERT INTO panel_bale_reminders (national_code, sent_at)
                VALUES (:nc, UTC_TIMESTAMP())
                ON DUPLICATE KEY UPDATE sent_at = UTC_TIMESTAMP()
            ");
            $save->execute([':nc' => $nationalCode]);
            return true;
        } finally {
            $release = $db->prepare("SELECT RELEASE_LOCK($lockName)");
            $release->execute([':nc' => $nationalCode]);
        }
    }

    /** POST /Notification/TestSend  —  ارسال پیام آزمایشی */
    public function testSend(): void {
        requireMethod('POST');
        requireAdmin();

        $b       = getRequestBody();
        $phone   = trim($b['phone']   ?? '');
        $message = trim($b['message'] ?? 'پیام آزمایشی از سامانه حراست');

        if (!$phone) errorResponse('شماره موبایل الزامی است');

        $result = BaleHelper::send($phone, $message);

        if ($result) {
            jsonResponse(['status' => true, 'message' => 'پیام با موفقیت ارسال شد']);
        } else {
            errorResponse('ارسال ناموفق بود. توکن و آدرس API را بررسی کنید.');
        }
    }
}
