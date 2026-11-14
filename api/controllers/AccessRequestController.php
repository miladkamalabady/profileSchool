<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../BaleHelper.php';

class AccessRequestController {

    /**
     * POST /AccessRequest/Submit
     * ثبت درخواست — کاربر از توکن شناسایی می‌شود
     */
    public function submit() {
        requireMethod('POST');
        $user = requireAuth();

        $b = getRequestBody();

        $required = ['subject','classification_level','access_zone','access_level',
                     'system_code','access_role'];
        foreach ($required as $f) {
            if (empty(trim($b[$f] ?? '')))
                errorResponse("فیلد $f الزامی است");
        }

        if ((int)($b['manager_is_manual'] ?? 0) === 1) {
            if (empty(trim($b['automation_letter_number'] ?? '')))
                errorResponse('شماره نامه اتوماسیون الزامی است');
            if (empty(trim($b['automation_letter_date'] ?? '')))
                errorResponse('تاریخ نامه اتوماسیون الزامی است');
        }

        $nc = $user['national_code'];
        $requesterPersonnelCode = trim($b['requester_personnel_code'] ?? '') ?: ($user['personnel_code'] ?? '');
        $requesterUnitDes = trim($b['requester_unit_des'] ?? '')
            ?: trim($b['requester_service_location'] ?? '')
            ?: trim($b['service_location'] ?? '');
        if (!$requesterUnitDes && $requesterPersonnelCode) {
            $requesterUnitDes = self::fetchUnitDes((string)$user['id'],(string)$requesterPersonnelCode);
        }

        $db = getDB();
        $db->prepare("
            INSERT INTO access_requests (
                letter_number, letter_date,
                automation_letter_number, automation_letter_date,
                subject, classification_level, access_zone, access_level,
                system_code, system_title, access_role, entry_gateway, username,
                requester_national_code, requester_full_name, requester_personnel_code,
                requester_position, requester_province, requester_region, requester_unit_des, requester_mobile,
                manager_national_code, manager_full_name, manager_position,
                manager_is_manual, status, current_step
            ) VALUES (
                :ln, :ld,
                :aln, :ald,
                :subj, :cl, :az, :al,
                :sc, :st, :ar, :eg, :un,
                :rnc, :rfn, :rpc,
                :rpos, :rprov, :rreg, :runit, :rmob,
                :mnc, :mfn, :mpos,
                :mim, 'pending', 0
            )
        ")->execute([
            ':ln'    => trim($b['letter_number']           ?? ''),
            ':ld'    => trim($b['letter_date']             ?? ''),
            ':aln'   => trim($b['automation_letter_number'] ?? ''),
            ':ald'   => trim($b['automation_letter_date']   ?? ''),
            ':subj'  => trim($b['subject']),
            ':cl'    => trim($b['classification_level']),
            ':az'    => trim($b['access_zone']),
            ':al'    => trim($b['access_level']),
            ':sc'    => trim($b['system_code']),
            ':st'    => trim($b['system_title']            ?? ''),
            ':ar'    => trim($b['access_role']),
            ':eg'    => trim($b['entry_gateway']           ?? ''),
            ':un'    => trim($b['username']                ?? ''),
            ':rnc'   => $nc,
            ':rfn'   => trim($b['requester_full_name']     ?? '') ?: ($user['first_name'] . ' ' . $user['last_name']),
            ':rpc'   => $requesterPersonnelCode,
            ':rpos'  => trim($b['requester_position']      ?? '') ?: ($user['position']       ?? ''),
            ':rprov' => trim($b['requester_province']      ?? '') ?: ($user['province_code']  ?? ''),
            ':rreg'  => trim($b['requester_region']        ?? '') ?: ($user['region_code']    ?? ''),
            ':runit' => $requesterUnitDes,
            ':rmob'  => trim($b['requester_mobile']        ?? '') ?: ($user['mobile']         ?? ''),
            ':mnc'   => trim($b['manager_national_code']   ?? ''),
            ':mfn'   => trim($b['manager_full_name']       ?? ''),
            ':mpos'  => trim($b['manager_position']        ?? ''),
            ':mim'   => (int)($b['manager_is_manual']      ?? 0),
        ]);

        $id = (int)$db->lastInsertId();

        $letterNumber = trim($b['letter_number'] ?? '');
        if (!$letterNumber) {
            $letterNumber = 'REQ-' . str_pad($id, 5, '0', STR_PAD_LEFT);
            $db->prepare("UPDATE access_requests SET letter_number = :ln WHERE id = :id")
               ->execute([':ln' => $letterNumber, ':id' => $id]);
        }

        // اطلاع‌رسانی بله
        try {
            BaleHelper::notifySubmit([
                'requester_full_name'  => $b['requester_full_name']    ?? ($user['first_name'] . ' ' . $user['last_name']),
                'subject'              => $b['subject']                 ?? '',
                'system_title'         => $b['system_title']            ?? '',
                'requester_mobile'     => $b['requester_mobile']        ?? $user['mobile'] ?? '',
                'manager_national_code'=> $b['manager_national_code']   ?? '',
                'manager_full_name'    => $b['manager_full_name']       ?? '',
                'manager_position'     => $b['manager_position']        ?? '',
            ], $letterNumber);
        } catch (Throwable $e) {}

        jsonResponse([
            'status'        => true,
            'id'            => $id,
            'letter_number' => $letterNumber,
            'message'       => 'درخواست با موفقیت ثبت شد',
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

    private static function userNameByNationalCode(PDO $db, string $nationalCode): string {
        if (!$nationalCode) return '';
        $stmt = $db->prepare("
            SELECT CONCAT(first_name, ' ', last_name) AS full_name
            FROM users
            WHERE national_code = :nc
            LIMIT 1
        ");
        $stmt->execute([':nc' => $nationalCode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return trim($row['full_name'] ?? '');
    }

    private static function currentApprover(PDO $db, array $req): array {
        $step = (int)($req['current_step'] ?? -1);
        $roles = ['مدیر بالادستی', 'مدیر پروژه', 'مسئول حراست'];
        $base = [
            'step'          => $step,
            'role_name'     => $roles[$step] ?? '',
            'national_code' => '',
            'full_name'     => '',
            'is_assigned'   => false,
        ];

        if (($req['status'] ?? '') !== 'pending') return $base;

        if ($step === 0) {
            $nationalCode = trim($req['manager_national_code'] ?? '');
            $fullName = trim($req['manager_full_name'] ?? '');

            if (!$nationalCode) {
                $stmt = $db->prepare("
                    SELECT manager_national_code
                    FROM user_managers
                    WHERE national_code = :nc
                    LIMIT 1
                ");
                $stmt->execute([':nc' => $req['requester_national_code'] ?? '']);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $nationalCode = trim($row['manager_national_code'] ?? '');
            }

            if ($nationalCode && !$fullName) {
                $fullName = self::userNameByNationalCode($db, $nationalCode);
            }

            $base['national_code'] = $nationalCode;
            $base['full_name'] = $fullName ?: $nationalCode;
            $base['is_assigned'] = (bool)$nationalCode;
            return $base;
        }

        if ($step === 1) {
            $zone = trim($req['access_zone'] ?? '');
            $province = trim($req['requester_province'] ?? '');
            $region = trim($req['requester_region'] ?? '');

            $candidates = [];
            if ($zone === 'headquarter') {
                $candidates[] = ['headquarter', '', ''];
            } elseif ($zone === 'province' && $province !== '') {
                $candidates[] = ['province', $province, ''];
            } elseif ($zone === 'region' && $province !== '' && $region !== '') {
                $candidates[] = ['region', $province, $region];
            }

            $stmt = $db->prepare("
                SELECT sm.national_code,
                       CONCAT(u.first_name, ' ', u.last_name) AS full_name
                FROM system_managers sm
                LEFT JOIN users u ON u.national_code = sm.national_code
                WHERE sm.system_code = :sc
                  AND sm.zone_type = :zt
                  AND sm.province_code = :prov
                  AND sm.region_code = :reg
                LIMIT 1
            ");

            foreach ($candidates as $candidate) {
                [$zoneType, $prov, $reg] = $candidate;
                $stmt->execute([
                    ':sc'   => $req['system_code'] ?? '',
                    ':zt'   => $zoneType,
                    ':prov' => $prov,
                    ':reg'  => $reg,
                ]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $nationalCode = trim($row['national_code'] ?? '');
                    $fullName = trim($row['full_name'] ?? '');
                    $base['national_code'] = $nationalCode;
                    $base['full_name'] = $fullName ?: $nationalCode;
                    $base['is_assigned'] = (bool)$nationalCode;
                    return $base;
                }
            }

            // Region admins automatically act as project managers for
            // every system within their own exact region.
            if ($zone === 'region' && $province !== '' && $region !== '') {
                $stmt = $db->prepare("
                    SELECT aa.national_code,
                           CONCAT(u.first_name, ' ', u.last_name) AS full_name
                    FROM admin_assignments aa
                    LEFT JOIN users u ON u.national_code = aa.national_code
                    WHERE aa.level = 'region'
                      AND aa.province_code = :prov AND aa.region_code = :reg
                    ORDER BY aa.national_code LIMIT 1
                ");
                $stmt->execute([':prov' => $province, ':reg' => $region]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $base['national_code'] = trim($row['national_code'] ?? '');
                    $base['full_name'] = trim($row['full_name'] ?? '') ?: $base['national_code'];
                    $base['is_assigned'] = (bool)$base['national_code'];
                }
            }
            return $base;
        }

        if ($step === 2) {
            $stmt = $db->prepare("
                SELECT so.national_code,
                       CONCAT(u.first_name, ' ', u.last_name) AS full_name
                FROM security_officers so
                LEFT JOIN users u ON u.national_code = so.national_code
                WHERE so.zone_type = :zone
                  AND ((so.zone_type = 'headquarter' AND so.province = '' AND so.region = '')
                    OR (so.zone_type = 'province' AND so.province = :prov AND so.region = '')
                    OR (so.zone_type = 'region' AND so.province = :prov AND so.region = :reg))
                ORDER BY (so.province <> '') DESC, (so.region <> '') DESC
                LIMIT 1
            ");
            $stmt->execute([
                ':zone' => $req['access_zone'] ?? '',
                ':prov' => $req['requester_province'] ?? '',
                ':reg'  => $req['requester_region'] ?? '',
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $nationalCode = trim($row['national_code'] ?? '');
                $fullName = trim($row['full_name'] ?? '');
                $base['national_code'] = $nationalCode;
                $base['full_name'] = $fullName ?: $nationalCode;
                $base['is_assigned'] = (bool)$nationalCode;
            }
        }

        return $base;
    }

    /**
     * GET /AccessRequest/GetList
     * لیست درخواست‌های کاربر احراز هویت‌شده
     */
    public function getList() {
        requireMethod('GET');
        $user = requireAuth();
        $nc   = $user['national_code'];

        $stmt = getDB()->prepare("
            SELECT id, letter_number, letter_date, subject, classification_level,
                   access_zone, access_level, system_title, access_role,
                   status, current_step, created_at
            FROM access_requests
            WHERE requester_national_code = :nc
            ORDER BY created_at DESC
        ");
        $stmt->execute([':nc' => $nc]);

        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    /**
     * GET /AccessRequest/GetInbox
     * کارتابل کاربر احراز هویت‌شده
     */
    public function getInbox() {
        requireMethod('GET');
        $user = requireAuth();
        $nc = $user['national_code'];
        $db = getDB();

        // Only the request's current approver can see it in their inbox.
        // HQ, province and region have separate project-manager and security scopes.
        $stmt = $db->prepare("
            SELECT DISTINCT ar.id, ar.letter_number, ar.letter_date, ar.subject,
                   ar.access_zone, ar.system_title, ar.access_role,
                   ar.requester_full_name, ar.status, ar.current_step, ar.created_at
            FROM access_requests ar
            WHERE ar.status = 'pending'
              AND (
                (ar.current_step = 0 AND (
                    ar.manager_national_code = :manager_nc
                    OR EXISTS (SELECT 1 FROM user_managers um
                               WHERE um.national_code = ar.requester_national_code
                                 AND um.manager_national_code = :mapped_manager_nc)
                ))
                OR
                (ar.current_step = 1 AND (
                  EXISTS (
                    SELECT 1 FROM admin_assignments aa
                    WHERE aa.national_code = :region_admin_nc
                      AND aa.level = 'region'
                      AND ar.access_zone = 'region'
                      AND aa.province_code = ar.requester_province
                      AND aa.region_code = ar.requester_region
                  )
                  OR EXISTS (
                    SELECT 1 FROM system_managers sm
                    WHERE sm.system_code = ar.system_code
                      AND sm.national_code = :project_nc
                      AND sm.zone_type = ar.access_zone
                      AND (
                         (ar.access_zone = 'headquarter'
                          AND sm.province_code = '' AND sm.region_code = '')
                         OR (ar.access_zone = 'province'
                          AND sm.province_code = ar.requester_province AND sm.region_code = '')
                         OR (ar.access_zone = 'region'
                          AND sm.province_code = ar.requester_province
                          AND sm.region_code = ar.requester_region)
                      )
                  )
                ))
                OR
                (ar.current_step = 2 AND EXISTS (
                    SELECT 1 FROM security_officers so
                    WHERE so.national_code = :security_nc
                      AND so.zone_type = ar.access_zone
                      AND (
                         (ar.access_zone = 'headquarter'
                          AND so.province = '' AND so.region = '')
                         OR (ar.access_zone = 'province'
                          AND so.province = ar.requester_province AND so.region = '')
                         OR (ar.access_zone = 'region'
                          AND so.province = ar.requester_province AND so.region = ar.requester_region)
                      )
                ))
              )
            ORDER BY ar.created_at DESC
        ");
        $stmt->execute([
            ':manager_nc' => $nc,
            ':mapped_manager_nc' => $nc,
            ':region_admin_nc' => $nc,
            ':project_nc' => $nc,
            ':security_nc' => $nc,
        ]);
        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    /**
     * GET /AccessRequest/GetById?id=xxx
     */
    public function getById() {
        requireMethod('GET');
        $user = requireAuth();
        $nc   = $user['national_code'];

        $id = (int)getQueryParam('id', 0);
        if (!$id) errorResponse('شناسه درخواست الزامی است');

        $db = getDB();
        $hasRequesterUnitDes = (bool)$db
            ->query("SHOW COLUMNS FROM access_requests LIKE 'requester_unit_des'")
            ->fetch();
        $requesterUnitDesSelect = $hasRequesterUnitDes
            ? "ar.requester_unit_des AS requester_unit_des_resolved,"
            : "'' AS requester_unit_des_resolved,";

        $stmt = $db->prepare("
            SELECT ar.*,
                   COALESCE(NULLIF(ar.requester_position,''), u.position) AS requester_position_resolved,
                   {$requesterUnitDesSelect}
                   COALESCE(zp.name, ar.requester_province) AS requester_province_name,
                   COALESCE(zr.name, ar.requester_region)   AS requester_region_name
            FROM access_requests ar
            LEFT JOIN users u ON u.national_code = ar.requester_national_code
            LEFT JOIN zones zp ON zp.code = ar.requester_province
            LEFT JOIN zones zr ON zr.code = ar.requester_region
            WHERE ar.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) errorResponse('درخواست یافت نشد', 404);
        $row['requester_position'] = $row['requester_position_resolved'] ?? $row['requester_position'];
        $row['requester_unit_des'] = $row['requester_unit_des_resolved'] ?? '';
        $row['requester_province_name'] = $row['requester_province_name'] ?? $row['requester_province'];
        $row['requester_region_name']   = $row['requester_region_name']   ?? $row['requester_region'];

        // ── بررسی دسترسی ──
        $allowed  = false;
        $reqProv  = $row['requester_province'] ?? '';
        $reqReg   = $row['requester_region']   ?? '';

        // ۱. متقاضی خودش
        if ($row['requester_national_code'] === $nc) $allowed = true;

        // ۲. مدیر بالادستی ثبت‌شده در فرم
        if (!$allowed && $row['manager_national_code'] === $nc) $allowed = true;

        // ۳. مدیر از جدول user_managers
        if (!$allowed) {
            $um = $db->prepare("SELECT 1 FROM user_managers WHERE national_code=:req AND manager_national_code=:nc LIMIT 1");
            $um->execute([':req' => $row['requester_national_code'], ':nc' => $nc]);
            if ($um->fetch()) $allowed = true;
        }

        // ۴. سوپر ادمین یا ادمین با zone مرتبط
        if (!$allowed) {
            if ((int)$user['is_admin']) {
                $allowed = true;
            } else {
                $aa = $db->prepare("SELECT level, province_code, region_code FROM admin_assignments WHERE national_code=:nc");
                $aa->execute([':nc' => $nc]);
                foreach ($aa->fetchAll(PDO::FETCH_ASSOC) as $a) {
                    if ($a['level'] === 'headquarter') { $allowed = true; break; }
                    if ($a['level'] === 'province' && $a['province_code'] === $reqProv) { $allowed = true; break; }
                    if ($a['level'] === 'region'   && $a['province_code'] === $reqProv && $a['region_code'] === $reqReg) { $allowed = true; break; }
                }
            }
        }

        // ۵. مدیر پروژه این سامانه
        if (!$allowed) {
            $pm = $db->prepare("SELECT 1 FROM system_managers WHERE national_code=:nc AND system_code=:sc LIMIT 1");
            $pm->execute([':nc' => $nc, ':sc' => $row['system_code']]);
            if ($pm->fetch()) $allowed = true;
        }

        // ۶. مسئول حراست مرتبط با zone درخواست
        if (!$allowed) {
            $so = $db->prepare("
                SELECT 1 FROM security_officers
                WHERE national_code=:nc
                  AND (province='' OR province=:prov)
                  AND (region=''   OR region=:reg)
                LIMIT 1
            ");
            $so->execute([':nc' => $nc, ':prov' => $reqProv, ':reg' => $reqReg]);
            if ($so->fetch()) $allowed = true;
        }

        if (!$allowed) errorResponse('دسترسی به این درخواست مجاز نیست', 403);

        $hStmt = $db->prepare("
            SELECT step, role_name, approver_national_code, approver_name,
                   action, comment, created_at
            FROM access_request_history
            WHERE request_id = :id
            ORDER BY created_at ASC
        ");
        $hStmt->execute([':id' => $id]);
        $currentApprover = self::currentApprover($db, $row);

        jsonResponse([
            'status'           => true,
            'data'             => $row,
            'history'          => $hStmt->fetchAll(),
            'current_approver' => $currentApprover,
        ]);
    }

    /**
     * GET /AccessRequest/GetArchive
     * آرشیو کارتابل کاربر احراز هویت‌شده
     */
    public function getArchive() {
        requireMethod('GET');
        $user = requireAuth();
        $nc   = $user['national_code'];

        $stmt = getDB()->prepare("
            SELECT DISTINCT
                ar.id, ar.letter_number, ar.letter_date, ar.subject,
                ar.access_zone, ar.system_title, ar.access_role,
                ar.requester_full_name, ar.status, ar.current_step, ar.created_at,
                h.action      AS my_action,
                h.role_name   AS my_role,
                h.created_at  AS acted_at
            FROM access_request_history h
            JOIN access_requests ar ON ar.id = h.request_id
            WHERE h.approver_national_code = :nc
            ORDER BY h.created_at DESC
        ");
        $stmt->execute([':nc' => $nc]);

        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    /**
     * POST /AccessRequest/Cancel
     * لغو درخواست — کاربر از توکن شناسایی می‌شود
     */
    public function cancel() {
        requireMethod('POST');
        $user = requireAuth();
        $nc   = $user['national_code'];

        $b  = getRequestBody();
        $id = (int)($b['id'] ?? 0);
        if (!$id) errorResponse('شناسه درخواست الزامی است');

        $db   = getDB();
        $stmt = $db->prepare("
            SELECT id, current_step, status, requester_national_code
            FROM access_requests WHERE id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $req = $stmt->fetch();

        if (!$req)                                          errorResponse('درخواست یافت نشد', 404);
        if ($req['requester_national_code'] !== $nc)        errorResponse('شما مجاز به لغو این درخواست نیستید', 403);
        if ($req['status'] !== 'pending')                   errorResponse('این درخواست قابل لغو نیست');
        if ((int)$req['current_step'] !== 0)                errorResponse('پس از تأیید مدیر بالادستی، لغو امکان‌پذیر نیست');

        $db->prepare("DELETE FROM access_requests WHERE id = :id")
           ->execute([':id' => $id]);

        jsonResponse(['status' => true, 'message' => 'درخواست با موفقیت حذف شد']);
    }

    /**
     * POST /AccessRequest/DoAction
     * ثبت اقدام — تأییدکننده از توکن شناسایی می‌شود
     */
    public function doAction() {
        requireMethod('POST');
        $user = requireAuth();

        $b      = getRequestBody();
        $id     = (int)($b['id']    ?? 0);
        $step   = (int)($b['step']  ?? -1);
        $action = trim($b['action'] ?? '');

        if (!$id)                                           errorResponse('شناسه درخواست الزامی است');
        if ($step < 0)                                      errorResponse('مرحله الزامی است');
        if (!in_array($action, ['approved','rejected','returned']))
                                                            errorResponse('اقدام نامعتبر است');

        $db   = getDB();
        $stmt = $db->prepare("SELECT id, current_step, status FROM access_requests WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $req  = $stmt->fetch();
        if (!$req)                                          errorResponse('درخواست یافت نشد', 404);
        if ($req['status'] !== 'pending')                   errorResponse('این درخواست قابل اقدام نیست');
        if ((int)$req['current_step'] !== $step)            errorResponse('مرحله ارسالی با مرحله فعلی درخواست مطابقت ندارد');

        $db->prepare("
            INSERT INTO access_request_history
                (request_id, step, role_name, approver_national_code, approver_name, action, comment)
            VALUES (:rid, :step, :role, :anc, :aname, :action, :comment)
        ")->execute([
            ':rid'     => $id,
            ':step'    => $step,
            ':role'    => trim($b['role_name'] ?? ''),
            ':anc'     => $user['national_code'],
            ':aname'   => $user['first_name'] . ' ' . $user['last_name'],
            ':action'  => $action,
            ':comment' => trim($b['comment']  ?? ''),
        ]);

        $newStep   = $step;
        $newStatus = 'pending';

        if ($action === 'approved') {
            if ($step < 2) { $newStep = $step + 1; }
            else            { $newStatus = 'approved'; }
        } elseif ($action === 'rejected') {
            $newStatus = 'rejected';
        } elseif ($action === 'returned') {
            $newStep = max(0, $step - 1);
            if ($step === 0) $newStatus = 'returned';
        }

        $db->prepare("
            UPDATE access_requests SET current_step = :step, status = :status WHERE id = :id
        ")->execute([':step' => $newStep, ':status' => $newStatus, ':id' => $id]);

        // اطلاع‌رسانی بله
        try {
            $fullReq = $db->prepare("SELECT * FROM access_requests WHERE id=:id LIMIT 1");
            $fullReq->execute([':id' => $id]);
            $reqRow = $fullReq->fetch();
            if ($reqRow) {
                BaleHelper::notifyAction(
                    $reqRow,
                    $action,
                    $user['first_name'] . ' ' . $user['last_name'],
                    trim($b['comment'] ?? ''),
                    $newStep,
                    $newStatus
                );
            }
        } catch (Throwable $e) {}

        jsonResponse([
            'status'         => true,
            'current_step'   => $newStep,
            'request_status' => $newStatus,
            'message'        => 'اقدام با موفقیت ثبت شد',
        ]);
    }
}