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
