<?php

class BaleService {

    const TOKEN_URL = 'http://192.168.0.96:5800/user/login/GetToken';
    const SEND_URL  = 'http://192.168.0.96:5800/api/BaleMessenger/sendMessage2';
    const USERNAME  = 'moslemi';
    const PASSWORD  = 'Mm@Aa@123456';
    const TOKEN_TTL = 3000; // 50 minutes

    private static $tokenFile = null;

    private static function getTokenFile(): string {
        if (!self::$tokenFile) {
            $dir = __DIR__ . '/../cache';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            self::$tokenFile = $dir . '/bale_token.json';
        }
        return self::$tokenFile;
    }

    private static function loadCachedToken(): string {
        $file = self::getTokenFile();
        if (!file_exists($file)) return '';
        $data = json_decode(file_get_contents($file), true);
        if (!is_array($data) || empty($data['token'])) return '';
        if (($data['expires'] ?? 0) < time()) return '';
        return $data['token'];
    }

    private static function saveToken(string $token): void {
        file_put_contents(self::getTokenFile(), json_encode([
            'token'   => $token,
            'expires' => time() + self::TOKEN_TTL,
        ]));
    }

    private static function clearToken(): void {
        $file = self::getTokenFile();
        if (file_exists($file)) unlink($file);
    }

    private static function fetchToken(): string {
        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'username' => self::USERNAME,
                'password' => self::PASSWORD,
            ],
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err) throw new RuntimeException('خطا در اتصال به سرور بله: ' . $err);
        if ($code !== 200) throw new RuntimeException("خطا در دریافت توکن بله (HTTP $code)");

        // Try JSON first, then raw string
        $data  = json_decode($res, true);
        $token = '';
        if (is_array($data)) {
            $token = $data['data'] ?? $data['Token'] ?? $data['token'] ?? $data['access_token'] ?? '';
            if (is_array($token)) $token = '';
        }
        if (!$token) $token = trim($res ?? '');
        if (!$token) throw new RuntimeException('توکن بله دریافت نشد');

        return $token;
    }

    private static function getToken(bool $forceRefresh = false): string {
        if (!$forceRefresh) {
            $cached = self::loadCachedToken();
            if ($cached) return $cached;
        }
        $token = self::fetchToken();
        self::saveToken($token);
        return $token;
    }

    /**
     * ارسال پیام به یک شماره موبایل
     * در صورت خطای احراز هویت، یک‌بار توکن را تجدید و دوباره تلاش می‌کند
     */
    public static function sendMessage(string $phone, string $message): void {
        if (!$phone || !$message) return;

        try {
            self::doSend($phone, $message, self::getToken());
        } catch (Throwable $e) {
            error_log('[BaleService] ' . $e->getMessage());
        }
    }

    private static function doSend(string $phone, string $message, string $token, bool $retry = true): void {
        $payload = json_encode([[
            'Phone'    => $phone,
            'Message'  => $message,
            'SendType' => '1',
        ]], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::SEND_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Token: ' . $token,
                'cache-control: no-cache',
            ],
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err) {
            throw new RuntimeException("خطا در ارسال پیام بله به $phone: $err");
        }

        // If auth failure, refresh token and retry once
        if (($code === 401 || $code === 403) && $retry) {
            self::clearToken();
            self::doSend($phone, $message, self::getToken(true), false);
            return;
        }

        if ($code !== 200) {
            error_log("[BaleService] ارسال به $phone ناموفق (HTTP $code): " . substr($res, 0, 200));
        }
    }
}
