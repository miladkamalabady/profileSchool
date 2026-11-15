<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $envKey = trim($key);
        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $envKey) && getenv($envKey) === false) {
            putenv($envKey . '=' . trim($value, "\"'"));
        }
    }
}

class UserController {

    /**
     * دسترسی را به کاربرانی که ادمین (سراسری یا بر اساس admin_assignments) هستند محدود می‌کند.
     */
    private function requireAdmin(array $currentUser): void {
        if (!empty($currentUser['is_admin'])) {
            return;
        }
        $db    = getDB();
        $aStmt = $db->prepare("SELECT COUNT(*) FROM admin_assignments WHERE national_code = :nc");
        $aStmt->execute([':nc' => $currentUser['national_code']]);
        if ((int)$aStmt->fetchColumn() > 0) {
            return;
        }
        errorResponse('دسترسی غیرمجاز', 403);
    }

    private function getZoneName(PDO $db, string $code): string {
        if (!$code) return '';
        $stmt = $db->prepare("SELECT name FROM zones WHERE code = :code LIMIT 1");
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row ? $row['name'] : '';
    }

    /**
     * GET /User/SSOLogin?code=<oauth_code>
     * کد OAuth را به my1.medu.ir می‌فرسته، اطلاعات کاربر می‌گیره، upsert می‌کنه و توکن برمی‌گردونه
     */
    public function ssoLogin() {
        requireMethod('GET');

        $code = trim(getQueryParam('code', ''));
        if (!$code)
            errorResponse('کد SSO الزامی است');

        // جلوگیری از HTTP Header Injection: فقط کاراکترهای مجاز یک کد OAuth پذیرفته می‌شود
        if (!preg_match('/^[A-Za-z0-9\-_.]{1,256}$/', $code))
            errorResponse('کد SSO نامعتبر است');

        $ssoUser = getenv('SSO_BASIC_AUTH_USER');
        $ssoPass = getenv('SSO_BASIC_AUTH_PASS');
        if ($ssoUser === false || $ssoPass === false)
            errorResponse('پیکربندی سرویس SSO ناقص است', 500);
        $ssoAuthHeader = 'Authorization: Basic ' . base64_encode($ssoUser . ':' . $ssoPass);

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://my1.medu.ir/api/sso/UserInfo',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => '',
            CURLOPT_HTTPHEADER     => [
                'code: ' . $code,
                $ssoAuthHeader,
                'Content-Length: 0'
            ],
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        if ($response === false)
            errorResponse('خطا در ارتباط با سرور SSO', 500);

        $result = json_decode($response, true);
        if (!$result || ($result['resultCode'] ?? 0) != 200)
            errorResponse($result['data'] ?? 'خطا در احراز هویت SSO', 401);

        $data          = $result['data'];
        $nationalCode  = (string)($data['nationalID']    ?? '');
        $firstName     = trim($data['firstName']         ?? '');
        $lastName      = trim($data['lastName']          ?? '');
        $position      = trim($data['orgPositionDesc']   ?? '');
        // Trusted SSO fields only. Verify these keys with actual provider payload.
        $orgPositionCode = trim((string)($data['orgPositionCode'] ?? $data['orgPositionId'] ?? ''));
        $schoolCode = trim((string)($data['schoolCode'] ?? $data['schoolId'] ?? ''));
        $unitType = trim((string)($data['orgUnitType'] ?? $data['organizationType'] ?? ''));
        $isSchoolStaff = $schoolCode !== '' || in_array(strtolower($unitType), ['school', 'مدرسه'], true);
        $personnelCode = (string)($data['personnelCode'] ?? '');
        $mobile        = trim($data['mobile']            ?? '');
        $regionId      = (string)($data['regionId']      ?? '');

        if (!$nationalCode)
            errorResponse('کد ملی از سرور SSO دریافت نشد', 500);

        // استخراج province_code و region_code از regionId
        $regionCode   = $regionId;
        $provinceCode = (strlen($regionId) >= 2) ? (substr($regionId, 0, -2) . '00') : '';

        $token = generateJWT(['national_code' => $nationalCode]);
        $db    = getDB();

        $stmt = $db->prepare("SELECT id, is_admin, org_position_code FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("
                UPDATE users SET
                    first_name = :fn, last_name = :ln, position = :pos,
                    org_position_code = COALESCE(NULLIF(:org_post, ''), org_position_code),
                    is_school_staff = :is_school,
                    personnel_code = :pc, mobile = :mob,
                    province_code = :pcode, region_code = :rcode,
                    token = :token, last_login = NOW()
                WHERE national_code = :nc
            ")->execute([
                ':fn'    => $firstName,    ':ln'    => $lastName,
                ':pos'   => $position,     ':org_post' => $orgPositionCode,
                ':is_school' => (int)$isSchoolStaff, ':pc' => $personnelCode,
                ':mob'   => $mobile,       ':pcode' => $provinceCode,
                ':rcode' => $regionCode,   ':token' => $token,
                ':nc'    => $nationalCode,
            ]);
            $userId  = (int)$existing['id'];
            $isAdmin = (bool)$existing['is_admin'];
        } else {
            $db->prepare("
                INSERT INTO users
                    (national_code, first_name, last_name, position, org_position_code, is_school_staff, personnel_code,
                     mobile, province_code, region_code, token, last_login)
                VALUES
                    (:nc, :fn, :ln, :pos, :org_post, :is_school, :pc, :mob, :pcode, :rcode, :token, NOW())
            ")->execute([
                ':nc'    => $nationalCode, ':fn'    => $firstName,
                ':ln'    => $lastName,     ':pos'   => $position,
                ':org_post' => $orgPositionCode, ':is_school' => (int)$isSchoolStaff,
                ':pc'    => $personnelCode,':mob'   => $mobile,
                ':pcode' => $provinceCode, ':rcode' => $regionCode,
                ':token' => $token,
            ]);
            $userId  = (int)$db->lastInsertId();
            $isAdmin = false;
        }

        // Preserve the existing DB code when the SSO response has no post ID.
        if ($orgPositionCode === '' && $existing) {
            $orgPositionCode = (string)($existing['org_position_code'] ?? '');
        }

        $isAnyAdmin = $isAdmin || count(getAdminAssignmentsForUser([
            'national_code' => $nationalCode,
            'position' => $position,
            'province_code' => $provinceCode,
        ])) > 0;

        $provinceName = $this->getZoneName($db, $provinceCode);
        $regionName   = $this->getZoneName($db, $regionCode);

        jsonResponse([
            'status'       => true,
            'token'        => $token,
            'is_any_admin' => $isAnyAdmin,
            'user'         => [
                'id'             => $userId,
                'national_code'  => $nationalCode,
                'first_name'     => $firstName,
                'last_name'      => $lastName,
                'full_name'      => trim($firstName . ' ' . $lastName),
                'position'       => $position,
                'org_position_code' => $orgPositionCode,
                'is_school_staff' => $isSchoolStaff,
                'personnel_code' => $personnelCode,
                'mobile'         => $mobile,
                'province_code'  => $provinceCode,
                'region_code'    => $regionCode,
                'allowed_request_zones' => getAllowedRequestZones([
                    'province_code' => $provinceCode, 'region_code' => $regionCode,
                ]),
                'province_name'  => $provinceName,
                'region_name'    => $regionName,
                'is_admin'       => $isAdmin,
                'is_any_admin'   => $isAnyAdmin,
            ],
        ]);
    }

    /**
     * GET /User/Me
     * Header: Authorization: Bearer <token>
     */
    public function me() {
        requireMethod('GET');
        $user = requireAuth();
        $db   = getDB();

        $provinceCode = $user['province_code'] ?? '';
        $regionCode   = $user['region_code']   ?? '';

        $unitDes = '';
        if (!empty($user['personnel_code'])) {
            $unitDes = self::fetchUnitDes((string)$user['id'],(string)$user['personnel_code']);
        }

        $isAnyAdmin = (bool)$user['is_admin'] || count(getAdminAssignmentsForUser($user)) > 0;
        jsonResponse([
            'status' => true,
            'is_any_admin' => $isAnyAdmin,
            'user'   => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'org_position_code' => $user['org_position_code'] ?? '',
                'is_school_staff' => (bool)($user['is_school_staff'] ?? false),
                'personnel_code' => $user['personnel_code'],
                'province_code'  => $provinceCode,
                'region_code'    => $regionCode,
                'allowed_request_zones' => getAllowedRequestZones($user),
                'province_name'  => $this->getZoneName($db, $provinceCode),
                'region_name'    => $this->getZoneName($db, $regionCode),
                'mobile'         => $user['mobile'],
                'is_admin'       => (bool)$user['is_admin'],
                'is_any_admin'   => $isAnyAdmin,
                'unit_des'       => $unitDes,
            ],
        ]);
    }

    private static function fetchUnitDes(int $userId, string $personnelCode): string
{
    $cachedLocation = '';

    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                location,
                updated_at,
                CASE
                    WHEN updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    THEN 1
                    ELSE 0
                END AS is_fresh
            FROM users
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute([
            ':id' => $userId
        ]);

        $user = $stmt->fetch();

        if ($user) {
            $cachedLocation = trim((string)($user['location'] ?? ''));

            // location داریم و هنوز یک هفته نگذشته
            if (
                $cachedLocation !== '' &&
                (int)($user['is_fresh'] ?? 0) === 1
            ) {
                return $cachedLocation;
            }
        }

        /*
         * اگر location نداریم یا بیشتر از یک هفته گذشته،
         * از API دریافت می‌کنیم.
         */
        $unitDesToken = getenv('UNIT_DES_API_TOKEN');

        // اگر API قابل استفاده نبود، مقدار قبلی را برگردان
        if (!$unitDesToken) {
            return $cachedLocation;
        }

        $ch = curl_init(
            'http://192.168.4.113:5100/api/hokm/SignificationList'
        );

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'empId' => $personnelCode
            ]),
            CURLOPT_HTTPHEADER     => [
                'token: ' . $unitDesToken,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);

        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        // اگر API خطا داد، location قبلی را از DB برگردان
        if ($code !== 200 || !$res) {
            return $cachedLocation;
        }

        $data = json_decode($res, true);

        if (
            !is_array($data) ||
            empty($data[0]['UnitDes'])
        ) {
            return $cachedLocation;
        }

        $location = trim((string)$data[0]['UnitDes']);

        if ($location === '') {
            return $cachedLocation;
        }

        /*
         * API موفق بوده؛ location را ذخیره می‌کنیم
         * و زمان کش را هم تازه می‌کنیم.
         */
        $updateStmt = $db->prepare("
            UPDATE users
            SET
                location = :location,
                updated_at = NOW()
            WHERE id = :id
        ");

        $updateStmt->execute([
            ':location' => $location,
            ':id'       => $userId,
        ]);

        return $location;

    } catch (Throwable $e) {
        // در صورت خطای DB/API، در صورت وجود مقدار قبلی را نگه می‌داریم
        return $cachedLocation;
    }
}

    /**
     * GET /User/GetByNationalCode?national_code=xxx
     * کاربر را از دیتابیس herasat بر اساس کدملی برمی‌گرداند و توکن جدید صادر می‌کند
     */
    public function getByNationalCode() {
        requireMethod('GET');

        // این متد یک توکن معتبر جدید صادر می‌کند، پس بدون احراز هویت و بررسی نقش ادمین
        // هر کاربر می‌تواند با حدس زدن کدملی، هویت هر کاربر دیگری را جعل کند (Account Takeover).
        $currentUser = requireAuth();
        $this->requireAdmin($currentUser);

        $nationalCode = trim(getQueryParam('national_code', ''));
        if (!$nationalCode)
            errorResponse('کد ملی الزامی است');
        if (!preg_match('/^\d{10}$/', $nationalCode))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $user = $stmt->fetch();

        if (!$user)
            errorResponse('کاربر با این کد ملی یافت نشد', 404);

        $token = generateJWT(['national_code' => $nationalCode]);
        $db->prepare("UPDATE users SET token = :token, last_login = NOW() WHERE national_code = :nc")
           ->execute([':token' => $token, ':nc' => $nationalCode]);

        // بررسی نقش ادمین: سوپر ادمین یا ادمین استان/منطقه
        $aStmt = $db->prepare("SELECT COUNT(*) FROM admin_assignments WHERE national_code = :nc");
        $aStmt->execute([':nc' => $nationalCode]);
        $isAnyAdmin = (bool)$user['is_admin'] || count(getAdminAssignmentsForUser($user)) > 0;

        jsonResponse([
            'status'       => true,
            'token'        => $token,
            'is_any_admin' => $isAnyAdmin,
            'user'         => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'personnel_code' => $user['personnel_code'],
                'province_code'  => $user['province_code'] ?? '',
                'region_code'    => $user['region_code']   ?? '',
                'mobile'         => $user['mobile'],
                'is_admin'       => (bool)$user['is_admin'],
                'is_any_admin'   => $isAnyAdmin,
            ],
        ]);
    }

    /**
     * GET /User/GetInfo?national_code=xxx
     * اطلاعات کاربر را برمی‌گرداند بدون صدور توکن جدید (برای جستجوی مدیر)
     */
    public function getInfo() {
        requireMethod('GET');

        // بدون این بررسی، هر کاربر (حتی بدون لاگین) می‌توانست با حدس زدن کدملی
        // اطلاعات شخصی (نام، موبایل، ...) هر کاربر دیگری را ببیند (IDOR).
        requireAuth();

        $nationalCode = trim(getQueryParam('national_code', ''));
        if (!$nationalCode)
            errorResponse('کد ملی الزامی است');
        if (!preg_match('/^\d{10}$/', $nationalCode))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $user = $stmt->fetch();

        if (!$user)
            errorResponse('کاربر با این کد ملی یافت نشد', 404);

        jsonResponse([
            'status' => true,
            'user'   => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'personnel_code' => $user['personnel_code'],
                'mobile'         => $user['mobile'],
            ],
        ]);
    }

    /**
 * دریافت مدیر کاربر از سرویس پرسنلی.
 * خروجی سرویس به صورت آرایه است؛ آیتم اول مدیر در نظر گرفته می‌شود.
 */
private static function fetchEmployeeManager(string $employeeId): ?array
{
    try {
        $url = 'http://192.168.4.95:8015/api/Employee/GetEmployeeManager?EmployeeId='
             . urlencode($employeeId);

        $apiKey = getenv('EMPLOYEE_MANAGER_API_KEY');
        // errorResponse($apiKey);
        if (!$apiKey) return null;

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET         => true,
            CURLOPT_HTTPHEADER      => [
                'ApiKey: ' . $apiKey,
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            return null;
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            return null;
        }

        // اگر پاسخ به شکل { data: [...] } باشد
        if (isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        if (empty($data)) {
            return null;
        }

        // اگر فقط یک آبجکت برگشته بود، آن را هم آرایه می‌کنیم
        if (isset($data['nationalCode']) ||
            isset($data['NationalCode']) ||
            isset($data['nationalId']) ||
            isset($data['NationalID'])) {

            $data = [$data];
        }

        return array_values($data);

    } catch (Throwable $e) {
        return null;
    }
}

/**
 * نام فیلدهای سرویس ممکن است با این مقادیر تفاوت داشته باشد؛
 * در صورت نیاز کلیدها را مطابق پاسخ واقعی سرویس اصلاح کن.
 */
private static function getApiValue(array $data, array $keys, string $default = ''): string {
    foreach ($keys as $key) {
        if (isset($data[$key]) && $data[$key] !== null && $data[$key] !== '') {
            return trim((string)$data[$key]);
        }
    }

    return $default;
}


    /**
     * GET /User/GetManager?national_code=xxx
     * مدیر بالادستی کاربر را از جدول user_managers برمی‌گرداند
     */
public function getManager()
{
    requireMethod('GET');

    // بدون احراز هویت، هر کاربر می‌توانست با کدملی دلخواه این متد را صدا بزند و
    // باعث نوشتن/بروزرسانی رکورد در جداول users و user_managers شود (IDOR + Write).
    requireAuth();

    $nationalCode = trim(getQueryParam('national_code', ''));

    if (!$nationalCode) {
        errorResponse('کد ملی الزامی است');
    }
    if (!preg_match('/^\d{10}$/', $nationalCode)) {
        errorResponse('کدملی باید ۱۰ رقم باشد');
    }

    $db = getDB();

    // اطلاعات کاربر
    $userStmt = $db->prepare("
        SELECT national_code, personnel_code
        FROM users
        WHERE national_code = :nc
        LIMIT 1
    ");

    $userStmt->execute([
        ':nc' => $nationalCode
    ]);

    $user = $userStmt->fetch();

    if (!$user) {
        errorResponse('کاربر با این کد ملی یافت نشد', 404);
    }

    $employeeId = trim((string)($user['personnel_code'] ?? ''));

    if (!$employeeId) {
        jsonResponse([
            'status'  => true,
            'managers' => []
        ]);
        return;
    }

    // دریافت همه مدیرها
    $apiManagers = self::fetchEmployeeManager($employeeId);

    if (!$apiManagers) {
        jsonResponse([
            'status'   => true,
            'managers' => []
        ]);
        return;
    }

    /*
     * تبدیل اطلاعات سرویس به ساختار استاندارد
     */
    $managers = [];

    foreach ($apiManagers as $apiManager) {

        if (!is_array($apiManager)) {
            continue;
        }

        $managerNationalCode = self::getApiValue($apiManager, [
            'nationalCode',
            'NationalCode',
            'nationalId',
            'NationalID'
        ]);

        if (!$managerNationalCode) {
            continue;
        }

        $firstName = self::getApiValue($apiManager, [
            'firstName',
            'FirstName',
            'name',
            'Name'
        ]);

        $lastName = self::getApiValue($apiManager, [
            'lastName',
            'LastName',
            'family',
            'Family'
        ]);

        $position = self::getApiValue($apiManager, [
            'orgPositionDesc',
            'OrgPositionDesc',
            'position',
            'orgUnitTitle'
        ]);

        $personnelCode = self::getApiValue($apiManager, [
            'personnelCode',
            'PersonnelCode',
            'employeeId',
            'EmployeeId'
        ]);

        $mobile = self::getApiValue($apiManager, [
            'mobile',
            'Mobile',
            'mobileNumber',
            'MobileNumber'
        ]);

        $managers[] = [
            'national_code'  => $managerNationalCode,
            'full_name'      => trim($firstName . ' ' . $lastName),
            'position'       => $position,
            'personnel_code' => $personnelCode,
            'mobile'         => $mobile,
        ];
    }

    /*
     * اگر مدیر پیدا نشد
     */
    if (empty($managers)) {
        jsonResponse([
            'status'  => true,
            'managers' => []
        ]);
        return;
    }

    /*
     * فقط نفر اول در دیتابیس ذخیره می‌شود
     */
    $firstManager = $managers[0];

    $managerNationalCode = $firstManager['national_code'];

    // ثبت / بروزرسانی مدیر در users
    $db->prepare("
        INSERT INTO users (
            national_code,
            first_name,
            last_name,
            position,
            personnel_code,
            mobile
        )
        VALUES (
            :nc,
            :fn,
            :ln,
            :position,
            :pc,
            :mobile
        )
        ON DUPLICATE KEY UPDATE
            first_name = :fn_update,
            last_name = :ln_update,
            position = :position_update,
            personnel_code = :pc_update,
            mobile = :mobile_update
    ")->execute([
        ':nc'              => $managerNationalCode,
        ':fn'              => explode(' ', $firstManager['full_name'])[0] ?? '',
        ':ln'              => trim(
            str_replace(
                explode(' ', $firstManager['full_name'])[0] ?? '',
                '',
                $firstManager['full_name']
            )
        ),
        ':position'        => $firstManager['position'],
        ':pc'              => $firstManager['personnel_code'],
        ':mobile'          => $firstManager['mobile'],

        ':fn_update'       => explode(' ', $firstManager['full_name'])[0] ?? '',
        ':ln_update'       => trim(
            str_replace(
                explode(' ', $firstManager['full_name'])[0] ?? '',
                '',
                $firstManager['full_name']
            )
        ),
        ':position_update' => $firstManager['position'],
        ':pc_update'       => $firstManager['personnel_code'],
        ':mobile_update'   => $firstManager['mobile'],
    ]);

    /*
     * ثبت نگاشت فقط برای نفر اول
     */
    $db->prepare("
        INSERT INTO user_managers (
            national_code,
            manager_national_code
        )
        VALUES (
            :nc,
            :mnc
        )
        ON DUPLICATE KEY UPDATE
            manager_national_code = :mnc_update
    ")->execute([
        ':nc'         => $nationalCode,
        ':mnc'        => $managerNationalCode,
        ':mnc_update' => $managerNationalCode,
    ]);

    /*
     * همه مدیرها برای فرانت
     */
    jsonResponse([
        'status'   => true,
        'managers' => $managers
    ]);
}

    /**
     * POST /User/SetManager
     * body: { national_code, manager_national_code }
     * ثبت یا بروزرسانی مدیر بالادستی یک کاربر
     */
    public function setManager() {
        requireMethod('POST');

        // بدون این بررسی، هر کاربر (حتی ناشناس) می‌توانست مدیر بالادستیِ هر کاربر دیگری
        // را دلخواه تغییر دهد (Broken Access Control / تخریب داده).
        $currentUser = requireAuth();
        $this->requireAdmin($currentUser);

        $body                = getRequestBody();
        $nationalCode        = trim($body['national_code']         ?? '');
        $managerNationalCode = trim($body['manager_national_code'] ?? '');

        if (!$nationalCode || !$managerNationalCode)
            errorResponse('کدملی کاربر و کدملی مدیر الزامی است');

        if (!preg_match('/^\d{10}$/', $nationalCode) || !preg_match('/^\d{10}$/', $managerNationalCode))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        $db = getDB();

        $db->prepare("
            INSERT INTO user_managers (national_code, manager_national_code)
            VALUES (:nc, :mnc)
            ON DUPLICATE KEY UPDATE manager_national_code = :mnc2
        ")->execute([
            ':nc'   => $nationalCode,
            ':mnc'  => $managerNationalCode,
            ':mnc2' => $managerNationalCode,
        ]);

        jsonResponse(['status' => true, 'message' => 'مدیر بالادستی با موفقیت ثبت شد']);
    }

    /**
     * POST /User/Logout
     */
    public function logout() {
        requireMethod('POST');
        $token = getBearerToken();
        if ($token) {
            getDB()->prepare("UPDATE users SET token = NULL WHERE token = :token")
                   ->execute([':token' => $token]);
        }
        jsonResponse(['status' => true]);
    }
}