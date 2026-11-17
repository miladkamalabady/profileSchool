<?php

/*
 * تنظیمات JWT
 * ترجیحاً این سه ثابت را در config.php تعریف کنید تا اینجا override نشوند.
 * JWT_SECRET حتماً باید یک مقدار طولانی و تصادفی و مخفی باشد (نه مقدار پیش‌فرض زیر).
 */
if (!defined('JWT_SECRET')) {
    $jwtSecret = getenv('JWT_SECRET');
    if (!is_string($jwtSecret) || strlen($jwtSecret) < 32) {
        throw new RuntimeException('JWT_SECRET must be configured with at least 32 random characters');
    }
    define('JWT_SECRET', $jwtSecret);
}
if (!defined('JWT_ISSUER'))  define('JWT_ISSUER', 'herasat-app');
if (!defined('JWT_EXPIRE'))  define('JWT_EXPIRE', 60 * 60 * 8); // 8 ساعت، به ثانیه

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    $pad = strlen($data) % 4;
    if ($pad) $data .= str_repeat('=', 4 - $pad);
    return base64_decode(strtr($data, '-_', '+/'));
}

function generateJWT(array $payload): string {
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];

    $payload['iss'] = JWT_ISSUER;
    $payload['iat'] = time();
    $payload['exp'] = time() + JWT_EXPIRE;

    $base64Header  = base64UrlEncode(json_encode($header));
    $base64Payload = base64UrlEncode(json_encode($payload));

    $signature = hash_hmac('sha256', $base64Header . '.' . $base64Payload, JWT_SECRET, true);
    $base64Signature = base64UrlEncode($signature);

    return $base64Header . '.' . $base64Payload . '.' . $base64Signature;
}

/**
 * امضا و انقضای توکن را بررسی می‌کند.
 * در صورت معتبر بودن، payload را برمی‌گرداند؛ در غیر این صورت null.
 */
function verifyJWT(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$base64Header, $base64Payload, $base64Signature] = $parts;

    $expectedSignature       = hash_hmac('sha256', $base64Header . '.' . $base64Payload, JWT_SECRET, true);
    $expectedBase64Signature = base64UrlEncode($expectedSignature);

    // مقایسه امن در برابر timing attack
    if (!hash_equals($expectedBase64Signature, $base64Signature)) return null;

    $payload = json_decode(base64UrlDecode($base64Payload), true);
    if (!is_array($payload)) return null;

    // === این چک همان چیزی است که قبلاً اصلاً انجام نمی‌شد ===
    if (!isset($payload['exp']) || time() >= (int)$payload['exp']) return null;

    return $payload;
}

function setCorsHeaders() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse(string $message, int $status = 400) {
    jsonResponse(['status' => false, 'message' => $message], $status);
}

function getRequestBody(): array {
    $body = file_get_contents('php://input');
    if (empty($body)) return $_REQUEST;
    $data = json_decode($body, true);
    return is_array($data) ? $data : $_REQUEST;
}

function getQueryParam(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

function requireMethod(string $method) {
    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($method))
        errorResponse('Method not allowed', 405);
}

function getBearerToken(): ?string {
    // Try $_SERVER first (works with .htaccess RewriteRule passthrough)
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $h = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(.+)/i', $h, $m)) return trim($m[1]);
    return null;
}

function requireAuth(): array {
    $token = getBearerToken();
    if (!$token) errorResponse('توکن ارسال نشده', 401);

    // ۱. بررسی امضا و انقضای JWT (قبلاً اصلاً چک نمی‌شد و توکن هیچوقت expire نمی‌شد)
    $payload = verifyJWT($token);
    if (!$payload || empty($payload['national_code'])) errorResponse('توکن نامعتبر یا منقضی شده است', 401);

    // ۲. تطبیق با آخرین توکن ذخیره‌شده در دیتابیس
    //    این چک باعث می‌شود logout() و ورود مجدد (که توکن را عوض می‌کند) همچنان توکن‌های قبلی را باطل کنند
    $stmt = getDB()->prepare("SELECT * FROM users WHERE national_code = :nc LIMIT 1");
    $stmt->execute([':nc' => $payload['national_code']]);
    $user = $stmt->fetch();

    if (!$user || empty($user['token']) || !hash_equals((string)$user['token'], $token)) {
        errorResponse('توکن نامعتبر است', 401);
    }

    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if (!(int)$user['is_admin']) errorResponse('دسترسی مجاز نیست', 403);
    return $user;
}

// SSO-derived provincial IT chief entitlement (never global admin).
// Do not persist a grant: eligibility is reevaluated from the user's current
// trusted SSO-synchronized job title and province on every request.
function isProvincialITChief(array $user): bool {
    $title = trim((string)($user['position'] ?? ''));
    $title = str_replace(['ي', 'ك', '‌'], ['ی', 'ک', ' '], $title);
    $title = preg_replace('/\\s+/u', ' ', $title);
    $province = trim((string)($user['province_code'] ?? ''));
    return $title === 'رئیس اداره فناوری اطلاعات'
        && $province !== ''
        && preg_match('/^[0-9]+$/', $province) === 1;
}

function getAdminAssignmentsForUser(array $user): array {
    $stmt = getDB()->prepare("SELECT level, province_code, region_code
                              FROM admin_assignments WHERE national_code = :nc");
    $stmt->execute([':nc' => $user['national_code']]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (isProvincialITChief($user)) {
        $province = trim((string)$user['province_code']);
        // Only the user's verified province is eligible. This entitlement
        // does not grant headquarter or super-admin privileges.
        $hasProvince = false;
        foreach ($assignments as $a) {
            if ($a['level'] === 'province' && $a['province_code'] === $province) {
                $hasProvince = true;
                break;
            }
        }
        if (!$hasProvince) {
            $assignments[] = ['level' => 'province', 'province_code' => $province, 'region_code' => ''];
        }
    }
    return $assignments;
}

// اجازه به هر سطح ادمین (سوپر ادمین، ادمین ستاد، ادمین استان، ادمین منطقه)
function requireAnyAdmin(): array {
    $user = requireAuth();
    $nc   = $user['national_code'];
    if ((int)$user['is_admin']) {
        return ['nc' => $nc, 'is_superadmin' => true, 'assignments' => []];
    }
    $assignments = getAdminAssignmentsForUser($user);
    if (!count($assignments)) errorResponse('دسترسی ادمین لازم است', 403);
    return ['nc' => $nc, 'is_superadmin' => false, 'assignments' => $assignments];
}

// The requester's organizational scope comes from SSO-synchronized user
// location, never from editable request body fields.
function getAllowedRequestZones(array $user): array {
    $province = trim((string)($user['province_code'] ?? ''));
    $region = trim((string)($user['region_code'] ?? ''));
    // HQ region codes used by the organization can be configured centrally;
    // 1000 and zero/blank represent HQ in the default geographic code scheme.
    $hqCodes = array_filter(array_map('trim', explode(',', (string)(getenv('HQ_REGION_CODES') ?: '1000,0000,0'))));
    if (in_array($region, $hqCodes, true)
        && ($province === $region || $province === '' || preg_match('/^0+$/', $province))) {
        return ['headquarter', 'province', 'region'];
    }
    if ($province === '' || !preg_match('/^[0-9]+$/', $region)) return [];
    if ($region === $province) return ['province', 'region'];
    // Region codes must be inside the user's current province.
    if (strlen($province) >= 3
        && substr($region, 0, -2) === substr($province, 0, -2)
        && substr($region, -2) !== '00') return ['region'];
    return [];
}

function requireAllowedRequestZone(array $user, string $zone): void {
    if (!in_array($zone, getAllowedRequestZones($user), true)) {
        errorResponse('امکان درخواست دسترسی در سطح بالاتر از حوزه سازمانی شما وجود ندارد', 403);
    }
}

// Regional administrators are project managers for every system in their own
// exact region. This permission is derived from current trusted assignments,
// not copied into system_managers (which would leave stale grants on revocation).
function isRegionalAdminProjectManager(PDO $db, string $nationalCode, string $provinceCode, string $regionCode): bool {
    if ($provinceCode === '' || $regionCode === '') return false;
    $stmt = $db->prepare("SELECT 1 FROM admin_assignments
                          WHERE national_code = :nc AND level = 'region'
                            AND province_code = :prov AND region_code = :reg
                          LIMIT 1");
    $stmt->execute([':nc' => $nationalCode, ':prov' => $provinceCode, ':reg' => $regionCode]);
    return (bool)$stmt->fetchColumn();
}

// Ensure appointed regional officers are themselves users of the region.
// Super administrators and HQ can appoint across locations; provincial admins
// may appoint within their province. Regional admins only within own region.
function callerCanAppointUserInZone(array $caller, array $target, string $zoneType, string $province, string $region): bool {
    if ($caller['is_superadmin']) return true;
    foreach ($caller['assignments'] as $a) {
        if ($a['level'] === 'headquarter') return true;
        if ($a['level'] === 'province' && $a['province_code'] === $province
            && (string)($target['province_code'] ?? '') === $province) return true;
        if ($a['level'] === 'region' && $zoneType === 'region'
            && $a['province_code'] === $province && $a['region_code'] === $region
            && (string)($target['province_code'] ?? '') === $province
            && (string)($target['region_code'] ?? '') === $region) return true;
    }
    return false;
}

// آیا کاربر می‌تواند PM/SO در این حوزه را مدیریت کند؟
// سوپر: همه / ادمین ستاد: همه / ادمین استان: استان خود + مناطق آن / ادمین منطقه: منطقه خود
function callerCanManageZone(array $caller, string $zone_type, string $province_code = '', string $region_code = ''): bool {
    if ($caller['is_superadmin']) return true;
    foreach ($caller['assignments'] as $a) {
        if ($a['level'] === 'headquarter') return true;
        if ($a['level'] === 'province' && $a['province_code'] === $province_code) {
            if ($zone_type === 'province') return true;
            if ($zone_type === 'region')   return true; // استان بر کل مناطق خود کنترل دارد
        }
        if ($zone_type === 'region' && $a['level'] === 'region' && $a['province_code'] === $province_code && $a['region_code'] === $region_code) return true;
    }
    return false;
}

// آیا کاربر می‌تواند ادمین در این سطح را تخصیص دهد؟
// سوپر: همه / ادمین ستاد: استان و منطقه / ادمین استان: منطقه در استان خود
function callerCanAssignAdmin(array $caller, string $level, string $province_code = '', string $region_code = ''): bool {
    if ($caller['is_superadmin']) return true;
    foreach ($caller['assignments'] as $a) {
        if ($a['level'] === 'headquarter' && in_array($level, ['province', 'region'])) return true;
        if ($a['level'] === 'province' && $level === 'region' && $a['province_code'] === $province_code) return true;
    }
    return false;
}
// Shared approval routing. Explicit system-specific managers and security
// assignments always take priority; fallback is restricted to exact province/region.
function accessRequestApprovers(PDO $db, array $req, int $step): array {
    if ($step !== 1 && $step !== 2) return [];
    $zone = (string)($req['access_zone'] ?? '');
    $province = (string)($req['requester_province'] ?? '');
    $region = (string)($req['requester_region'] ?? '');
    if (!in_array($zone, ['headquarter', 'province', 'region'], true)) return [];
    if ($zone !== 'headquarter' && $province === '') return [];
    if ($zone === 'region' && $region === '') return [];
    $sc = (string)($req['system_code'] ?? '');
    $p = $zone === 'headquarter' ? '' : $province;
    $g = $zone === 'region' ? $region : '';

    if ($step === 1) {
        $stmt = $db->prepare("SELECT sm.national_code, CONCAT(u.first_name,' ',u.last_name) AS full_name
            FROM system_managers sm JOIN users u ON u.national_code = sm.national_code
            WHERE sm.system_code = :sc AND sm.zone_type = :zone
              AND sm.province_code = :p AND sm.region_code = :g
            ORDER BY sm.national_code");
        $stmt->execute([':sc' => $sc, ':zone' => $zone, ':p' => $p, ':g' => $g]);
    } else {
        $stmt = $db->prepare("SELECT so.national_code, CONCAT(u.first_name,' ',u.last_name) AS full_name
            FROM security_officers so JOIN users u ON u.national_code = so.national_code
            WHERE so.zone_type = :zone AND so.province = :p AND so.region = :g
            ORDER BY so.national_code");
        $stmt->execute([':zone' => $zone, ':p' => $p, ':g' => $g]);
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) return $rows;
    if ($zone === 'headquarter') return [];

    // Regional administrators designated by province admins have precedence
    // over org-position defaults.
    if ($zone === 'region') {
        $stmt = $db->prepare("SELECT aa.national_code, CONCAT(u.first_name,' ',u.last_name) AS full_name
            FROM admin_assignments aa JOIN users u ON u.national_code = aa.national_code
            WHERE aa.level = 'region' AND aa.province_code = :p AND aa.region_code = :g
            ORDER BY aa.national_code");
        $stmt->execute([':p' => $province, ':g' => $region]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) return $rows;
    }

    // The fallback post codes are exact database values, not client inputs.
    $postCodes = $zone === 'region'
        ? ($step === 1 ? ['12299'] : ['5015'])
        : ($step === 2 ? ['4584', '13870'] : []);
    if ($postCodes) {
        $placeholders = implode(',', array_fill(0, count($postCodes), '?'));
        $sql = "SELECT national_code, CONCAT(first_name,' ',last_name) AS full_name
                  FROM users WHERE province_code = ?";
        $params = [$province];
        // Prefer the actual requester's region for post-code defaults, even
        // when the request itself is at province level. Never cross provinces.
        if ($region !== '') {
            $sql .= " AND region_code = ?";
            $params[] = $region;
        }
        $sql .= " AND org_position_code IN ($placeholders) ORDER BY national_code";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge($params, $postCodes));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) return $rows;
    }

    // Province admin, including the SSO-verified provincial IT chief, handles
    // provincial requests when no specialist or qualifying fallback is present.
    if ($zone === 'province') {
        $stmt = $db->prepare("SELECT DISTINCT u.national_code,
              CONCAT(u.first_name,' ',u.last_name) AS full_name
            FROM users u LEFT JOIN admin_assignments aa
              ON aa.national_code = u.national_code
              AND aa.level = 'province' AND aa.province_code = :assigned_province
            WHERE u.province_code = :user_province
              AND (aa.national_code IS NOT NULL OR u.position = :title)
            ORDER BY u.national_code");
        $stmt->execute([
            ':assigned_province' => $province,
            ':user_province' => $province,
            ':title' => 'رئیس اداره فناوری اطلاعات',
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return [];
}

