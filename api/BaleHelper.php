<?php

/**
 * کمکی ارسال پیام بله
 * استفاده: BaleHelper::send($phone, $message)
 */
class BaleHelper {

    private const API_URL   = 'http://192.168.0.96:5800/api/BaleMessenger/sendMessage';
    private const TOKEN_URL = 'http://192.168.0.96:5800/user/login/GetToken';

    private static function getSettings(): array {
        try {
            $stmt = getDB()->query("SELECT `key`, `value` FROM notification_settings");
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /** دریافت توکن از سرور بله و ذخیره در دیتابیس */
    public static function fetchAndStoreToken(): ?string {
        $url      = getenv('BALE_TOKEN_URL') ?: self::TOKEN_URL;
        $username = getenv('BALE_USERNAME') ?: '';
        $password = getenv('BALE_PASSWORD') ?: '';
        if ($username === '' || $password === '') return null;

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['username' => $username, 'password' => $password]),
        ]);
        $response = curl_exec($curl);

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
        if (!$phone || !$message) return false;

        $settings = self::getSettings();
        $token    = $settings['bale_token'] ?? '';
        $apiUrl   = getenv('BALE_API_URL') ?: self::API_URL;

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

        return $code >= 200 && $code < 300 && $response !== false;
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
        $approverName = trim($request['manager_full_name'] ?? '');
        if (!$approverName && !empty($request['manager_national_code'])) {
            try {
                $s = getDB()->prepare("SELECT full_name FROM users WHERE national_code=:nc LIMIT 1");
                $s->execute([':nc' => $request['manager_national_code']]);
                $mgr = $s->fetch();
                $approverName = trim($mgr['full_name'] ?? '');
            } catch (Throwable $e) {}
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
            self::send($request['requester_mobile'], self::render($tplR, $vars));
        }

        // به مدیر مستقیم
        $tplM = $settings['tpl_submit_manager'] ?? '';
        if ($tplM && !empty($request['manager_national_code'])) {
            try {
                $s = getDB()->prepare("SELECT mobile FROM users WHERE national_code=:nc LIMIT 1");
                $s->execute([':nc' => $request['manager_national_code']]);
                $mgr = $s->fetch();
                if ($mgr && $mgr['mobile']) {
                    self::send($mgr['mobile'], self::render($tplM, $vars));
                }
            } catch (Throwable $e) {}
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
        if (!$requesterMobile) {
            try {
                $s = getDB()->prepare("SELECT mobile FROM users WHERE national_code=:nc LIMIT 1");
                $s->execute([':nc' => $req['requester_national_code']]);
                $u = $s->fetch();
                $requesterMobile = $u['mobile'] ?? '';
            } catch (Throwable $e) {}
        }
//بازگشت مدیرمستقیم
if(empty($newStep)){
        $tplM = $settings['tpl_submit_manager'] ?? '';
        if ($tplM && !empty($req['manager_national_code'])) {
            try {
                $s = getDB()->prepare("SELECT mobile FROM users WHERE national_code=:nc LIMIT 1");
                $s->execute([':nc' => $req['manager_national_code']]);
                $mgr = $s->fetch();
                if ($mgr && $mgr['mobile']) {
                    self::send($mgr['mobile'], self::render($tplM, $vars));
                }
            } catch (Throwable $e) {}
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
            self::send($requesterMobile, self::render($tpl, $vars));
        }

                    
        // اطلاع به صاحب کارتابل مرحله بعد
        if (($action === 'approved' && $newStatus === 'pending' )|| $action === 'returned') {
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
                 //self::send('09186283451', "SELECT national_code AS pm_nc FROM system_managers WHERE system_code ='{$req['system_code']}' and zone_type ='{$req['access_zone']}' LIMIT 1");
                if ($col) {
                    $s = $db->prepare("SELECT national_code AS pm_nc FROM system_managers WHERE system_code =:sc and zone_type ='{$req['access_zone']}' LIMIT 1");
                    $s->execute([':sc' => $req['system_code']]);
                    $sys = $s->fetch();
                    if ($sys && $sys['pm_nc']) {
                        $s2 = $db->prepare("SELECT mobile FROM users WHERE national_code=:nc LIMIT 1");
                        $s2->execute([':nc' => $sys['pm_nc']]);
                        $u = $s2->fetch();
                        if ($u && $u['mobile']) $mobiles[] = $u['mobile'];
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
                      AND (so.region   = '' OR so.region   = :reg)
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
               
                self::send($mobile, $message);
            }
        } catch (Throwable $e) {}
    }
}
