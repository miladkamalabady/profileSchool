<?php

/**
 * کمکی ارسال پیام بله
 * استفاده: BaleHelper::send($phone, $message)
 */
class BaleHelper {

    private const API_URL   = 'http://192.168.0.96:5800/api/BaleMessenger/sendMessage';
    private const TOKEN_URL = 'http://192.168.0.96:5800/user/login/GetToken';
    private const USERNAME  = 'Farahani';
    private const PASSWORD  = 'MoslemiEshghAst';

    private static function getSettings(): array {
        try {
            $stmt = getDB()->query("SELECT `key`, `value` FROM notification_settings");
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /** نرمال‌سازی شماره همراه برای رکوردهای SSO و رکوردهای درج‌شده دستی */
    private static function normalizePhone(string $phone): string {
        $phone = strtr(trim($phone), [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ]);

        $phone = preg_replace('/\D+/', '', $phone) ?? '';

        if (strpos($phone, '0098') === 0) {
            $phone = '0' . substr($phone, 4);
        } elseif (strpos($phone, '98') === 0 && strlen($phone) === 12) {
            $phone = '0' . substr($phone, 2);
        } elseif (strlen($phone) === 10 && strpos($phone, '9') === 0) {
            $phone = '0' . $phone;
        }

        return $phone;
    }

    /**
     * واکشی کاربر با کدملی؛ fallback برای داده‌هایی که دستی و بدون صفر ابتدایی درج شده‌اند.
     */
    private static function findUserByNationalCode(string $nationalCode): array {
        $nationalCode = strtr(trim($nationalCode), [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ]);
        $nationalCode = preg_replace('/\D+/', '', $nationalCode) ?? '';
        if (!$nationalCode) return [];

        try {
            $s = getDB()->prepare("
                SELECT national_code, first_name, last_name, mobile
                FROM users
                WHERE TRIM(CAST(national_code AS CHAR)) = :nc
                   OR LPAD(TRIM(CAST(national_code AS CHAR)), 10, '0') = :nc2
                ORDER BY (TRIM(CAST(national_code AS CHAR)) = :nc3) DESC
                LIMIT 1
            ");
            $s->execute([
                ':nc'  => $nationalCode,
                ':nc2' => str_pad($nationalCode, 10, '0', STR_PAD_LEFT),
                ':nc3' => $nationalCode,
            ]);
            return $s->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[BaleHelper] user lookup failed: ' . $e->getMessage());
            return [];
        }
    }

    /** دریافت توکن از سرور بله و ذخیره در دیتابیس */
    public static function fetchAndStoreToken(): ?string {
        $url      = self::TOKEN_URL;
        $username = self::USERNAME;
        $password = self::PASSWORD;

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['username' => $username, 'password' => $password]),
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        if (!$response) return null;

        $data  = json_decode($response, true);
        $token = null;

        if (is_array($data)) {
            $token = $data['token'] ?? $data['Token'] ?? $data['access_token'] ?? $data['data'] ?? null;
            if (is_array($token)) $token = null;
        }
        // اگر پاسخ مستقیماً توکن بود (رشته ساده)
        if (!$token && is_string($response) && strlen(trim($response)) > 20 && strpos(trim($response), '{') !== 0) {
            $token = trim($response, " \t\n\r\"'");
        }

        if ($token) {
            try {
                getDB()->prepare(
                    "INSERT INTO notification_settings (`key`,`value`) VALUES ('bale_token',:v)
                     ON DUPLICATE KEY UPDATE `value`=:v2"
                )->execute([':v' => $token, ':v2' => $token]);
            } catch (Throwable $e) {}
        }

        return $token ?: null;
    }

    /** ارسال پیام واحد */
    public static function send(string $phone, string $message): bool {
        $phone = self::normalizePhone($phone);
        if (!$phone || !$message) return false;

        // سرویس بله برای این سامانه با شماره همراه 09xxxxxxxxx کار می‌کند.
        if (!preg_match('/^09\d{9}$/', $phone)) {
            error_log('[BaleHelper] invalid mobile format: ' . $phone);
            return false;
        }

        $settings = self::getSettings();
        $token    = $settings['bale_token'] ?? '';
        $apiUrl   = self::API_URL;

        // اگر توکن نداریم، یک بار بگیر
        if (!$token) {
            $token = self::fetchAndStoreToken();
            if (!$token) return false;
        }

        if (!self::doSend($apiUrl, $token, $phone, $message)) {
            // توکن منقضی شده — رفرش و دوباره تلاش
            $token = self::fetchAndStoreToken();
            if ($token) {
                return self::doSend($apiUrl, $token, $phone, $message);
            }
            return false;
        }
        return true;
    }

    private static function doSend(string $apiUrl, string $token, string $phone, string $message): bool {
        $payload = json_encode(
            [['Phone' => $phone, 'Message' => $message, 'SendType' => '1']],
            JSON_UNESCAPED_UNICODE
        );

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Token: ' . $token,
            ],
        ]);
        $response = curl_exec($curl);
        $code     = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error    = curl_error($curl);
        curl_close($curl);

        if ($response === false || $code < 200 || $code >= 300) {
            error_log('[BaleHelper] send failed for ' . $phone . ' HTTP=' . $code . ' error=' . $error . ' response=' . substr((string)$response, 0, 300));
            return false;
        }

        return true;
    }

    /** جایگزینی متغیرها در قالب پیام: {requester_name}، {subject} و غیره */
    public static function render(string $template, array $vars): string {
        foreach ($vars as $k => $v) {
            $template = str_replace('{' . $k . '}', (string)$v, $template);
        }
        return $template;
    }

    /** اطلاع‌رسانی پس از ثبت درخواست */
    public static function notifySubmit(array $request, string $letterNumber): void {
        $settings = self::getSettings();
        $managerUser = [];
        if (!empty($request['manager_national_code'])) {
            $managerUser = self::findUserByNationalCode((string)$request['manager_national_code']);
        }

        $approverName = trim($request['manager_full_name'] ?? '');
        if (!$approverName && $managerUser) {
            $approverName = trim(($managerUser['first_name'] ?? '') . ' ' . ($managerUser['last_name'] ?? ''));
        }
        if (!$approverName) {
            $approverName = $request['manager_national_code'] ?? '';
        }

        $vars = [
            'request_id'     => $letterNumber,
            'letter_number'  => $letterNumber,
            'requester_name' => $request['requester_full_name'] ?? '',
            'subject'        => $request['subject']             ?? '',
            'system'         => $request['system_title']        ?? '',
            'system_title'   => $request['system_title']        ?? '',
            'approver_name'  => $approverName,
            'actor_name'     => $request['requester_full_name'] ?? '',
        ];

        // به متقاضی
        $tplR = $settings['tpl_submit_requester'] ?? '';
        if ($tplR && !empty($request['requester_mobile'])) {
            self::send((string)$request['requester_mobile'], self::render($tplR, $vars));
        }

        // به مدیر مستقیم؛ کاربر SSO و کاربر درج‌شده دستی هر دو از جدول users resolve می‌شوند.
        $tplM = $settings['tpl_submit_manager'] ?? '';
        if ($tplM && !empty($request['manager_national_code'])) {
            $managerMobile = trim((string)($managerUser['mobile'] ?? ''));
            if ($managerMobile) {
                self::send($managerMobile, self::render($tplM, $vars));
            } else {
                error_log('[BaleHelper] manager mobile not found for national_code=' . (string)$request['manager_national_code']);
            }
        }
    }

    /** اطلاع‌رسانی پس از اقدام (تایید / رد / استرداد) */
    public static function notifyAction(
        array  $req,
        string $action,
        string $approverName,
        string $comment,
        int    $newStep,
        string $newStatus
    ): void {
        $settings = self::getSettings();
        $vars = [
            'request_id'     => $req['letter_number']       ?? '',
            'requester_name' => $req['requester_full_name'] ?? '',
            'subject'        => $req['subject']              ?? '',
            'system'         => $req['system_title']         ?? '',
            'approver_name'  => $approverName,
            'comment'        => $comment,
        ];

        // موبایل متقاضی
        $requesterMobile = $req['requester_mobile'] ?? '';
        if (!$requesterMobile && !empty($req['requester_national_code'])) {
            $u = self::findUserByNationalCode((string)$req['requester_national_code']);
            $requesterMobile = $u['mobile'] ?? '';
        }

        // بازگشت مدیر مستقیم
        if (empty($newStep)) {
            $tplM = $settings['tpl_submit_manager'] ?? '';
            if ($tplM && !empty($req['manager_national_code'])) {
                $mgr = self::findUserByNationalCode((string)$req['manager_national_code']);
                if (!empty($mgr['mobile'])) {
                    self::send((string)$mgr['mobile'], self::render($tplM, $vars));
                }
            }
        }

        // انتخاب قالب مناسب برای متقاضی
        if ($action === 'approved' && $newStatus === 'approved') {
            $tpl = $settings['tpl_approved_final'] ?? '';
        } elseif ($action === 'rejected') {
            $tpl = $settings['tpl_rejected'] ?? '';
        } elseif ($action === 'returned') {
            $tpl = $settings['tpl_returned'] ?? '';
        } else {
            $tpl = ''; // تایید میانی — اختیاری
        }

        if ($tpl && $requesterMobile) {
            self::send((string)$requesterMobile, self::render($tpl, $vars));
        }

        // اطلاع به صاحب کارتابل مرحله بعد
        if (($action === 'approved' && $newStatus === 'pending') || $action === 'returned') {
            $tplStep = $settings['tpl_approved_step'] ?? '';
            if ($tplStep) {
                self::notifyNextStepOwners($req, $newStep, self::render($tplStep, $vars));
            }
        }
    }

    private static function notifyNextStepOwners(array $req, int $newStep, string $message): void {
        try {
            $db      = getDB();
            $mobiles = [];

            if ($newStep === 1) {
                // مدیر پروژه سامانه
                $zoneColMap = [
                    'region'      => 'manager_nc_region',
                    'province'    => 'manager_nc_province',
                    'headquarter' => 'manager_nc_headquarter',
                ];
                $col = $zoneColMap[$req['access_zone']] ?? null;
                if ($col) {
                    $s = $db->prepare("SELECT national_code AS pm_nc FROM system_managers WHERE system_code =:sc and zone_type ='{$req['access_zone']}' LIMIT 1");
                    $s->execute([':sc' => $req['system_code']]);
                    $sys = $s->fetch();
                    if ($sys && $sys['pm_nc']) {
                        $u = self::findUserByNationalCode((string)$sys['pm_nc']);
                        if (!empty($u['mobile'])) $mobiles[] = $u['mobile'];
                    }
                }
            } elseif ($newStep === 2) {
                // مسئولان حراست
                $s = $db->prepare("
                    SELECT u.mobile
                    FROM security_officers so
                    JOIN users u ON u.national_code = so.national_code
                    WHERE so.zone_type = :zone
                      AND (so.province = '' OR so.province = :prov)
                      AND (so.region = '' OR so.region = :reg)
                ");
                $s->execute([
                    ':zone' => $req['access_zone'],
                    ':prov' => $req['requester_province'] ?? '',
                    ':reg'  => $req['requester_region']   ?? '',
                ]);
                foreach ($s->fetchAll() as $row) {
                    if ($row['mobile']) $mobiles[] = $row['mobile'];
                }
            }

            foreach (array_unique($mobiles) as $mobile) {
                self::send((string)$mobile, $message);
            }
        } catch (Throwable $e) {
            error_log('[BaleHelper] notify next step failed: ' . $e->getMessage());
        }
    }
}
