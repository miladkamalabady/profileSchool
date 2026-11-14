<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../BaleHelper.php';

/**
 * Request review/action endpoints.
 *
 * Security scopes may have multiple officers. Every officer assigned to the
 * request scope can act, while requesters see a generic security department
 * label instead of an individual officer name.
 */
class AccessRequestApprovalController {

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

    private static function projectManagerCandidates(array $req): array {
        // Do not escalate regional/provincial requests to a different scope.
        $zone = trim($req['access_zone'] ?? '');
        $province = trim($req['requester_province'] ?? '');
        $region = trim($req['requester_region'] ?? '');
        if ($zone === 'headquarter') return [['headquarter', '', '']];
        if ($zone === 'province' && $province !== '') return [['province', $province, '']];
        if ($zone === 'region' && $province !== '' && $region !== '') {
            return [['region', $province, $region]];
        }
        return [];
    }

    private static function isProjectManagerForRequest(PDO $db, array $req, string $nationalCode): bool {
        $stmt = $db->prepare("
            SELECT 1
            FROM system_managers
            WHERE national_code = :nc
              AND system_code = :sc
              AND zone_type = :zt
              AND province_code = :prov
              AND region_code = :reg
            LIMIT 1
        ");

        foreach (self::projectManagerCandidates($req) as $candidate) {
            [$zoneType, $province, $region] = $candidate;
            $stmt->execute([
                ':nc'   => $nationalCode,
                ':sc'   => $req['system_code'] ?? '',
                ':zt'   => $zoneType,
                ':prov' => $province,
                ':reg'  => $region,
            ]);
            if ($stmt->fetchColumn()) return true;
        }
        if (($req['access_zone'] ?? '') === 'region') {
            return isRegionalAdminProjectManager(
                $db, $nationalCode,
                (string)($req['requester_province'] ?? ''),
                (string)($req['requester_region'] ?? '')
            );
        }
        return false;
    }

    private static function isSecurityOfficerForRequest(PDO $db, array $req, string $nationalCode): bool {
        $stmt = $db->prepare("
            SELECT 1
            FROM security_officers
            WHERE national_code = :nc
              AND zone_type = :zone
              AND ((zone_type = 'headquarter' AND province = '' AND region = '')
                OR (zone_type = 'province' AND province = :prov AND region = '')
                OR (zone_type = 'region' AND province = :prov AND region = :reg))
            LIMIT 1
        ");
        $stmt->execute([
            ':nc'   => $nationalCode,
            ':zone' => $req['access_zone'] ?? '',
            ':prov' => $req['requester_province'] ?? '',
            ':reg'  => $req['requester_region'] ?? '',
        ]);
        return (bool)$stmt->fetchColumn();
    }

    private static function canUserAct(PDO $db, array $req, string $nationalCode): bool {
        if (($req['status'] ?? '') !== 'pending') return false;
        $step = (int)($req['current_step'] ?? -1);

        if ($step === 0) {
            if (($req['manager_national_code'] ?? '') === $nationalCode) return true;
            $stmt = $db->prepare("
                SELECT 1 FROM user_managers
                WHERE national_code = :requester
                  AND manager_national_code = :manager
                LIMIT 1
            ");
            $stmt->execute([
                ':requester' => $req['requester_national_code'] ?? '',
                ':manager'   => $nationalCode,
            ]);
            return (bool)$stmt->fetchColumn();
        }

        if ($step === 1) {
            return self::isProjectManagerForRequest($db, $req, $nationalCode);
        }

        if ($step === 2) {
            return self::isSecurityOfficerForRequest($db, $req, $nationalCode);
        }

        return false;
    }

    private static function currentApprover(PDO $db, array $req): array {
        $step  = (int)($req['current_step'] ?? -1);
        $roles = ['مدیر بالادستی', 'مدیر پروژه', 'مسئول حراست'];
        $base  = [
            'step'          => $step,
            'role_name'     => $roles[$step] ?? '',
            'national_code' => '',
            'full_name'     => '',
            'is_assigned'   => false,
        ];

        if (($req['status'] ?? '') !== 'pending') return $base;

        if ($step === 0) {
            $nationalCode = trim($req['manager_national_code'] ?? '');
            $fullName     = trim($req['manager_full_name'] ?? '');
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
            $base['full_name']     = $fullName ?: $nationalCode;
            $base['is_assigned']   = (bool)$nationalCode;
            return $base;
        }

        if ($step === 1) {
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
            foreach (self::projectManagerCandidates($req) as $candidate) {
                [$zoneType, $province, $region] = $candidate;
                $stmt->execute([
                    ':sc'   => $req['system_code'] ?? '',
                    ':zt'   => $zoneType,
                    ':prov' => $province,
                    ':reg'  => $region,
                ]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $base['national_code'] = trim($row['national_code'] ?? '');
                    $base['full_name']     = trim($row['full_name'] ?? '') ?: $base['national_code'];
                    $base['is_assigned']   = (bool)$base['national_code'];
                    return $base;
                }
            }
            // A regional admin also acts as project manager for all systems
            // in that exact region, even without a system_managers row.
            if (($req['access_zone'] ?? '') === 'region') {
                $stmt = $db->prepare("
                    SELECT aa.national_code,
                           CONCAT(u.first_name, ' ', u.last_name) AS full_name
                    FROM admin_assignments aa
                    LEFT JOIN users u ON u.national_code = aa.national_code
                    WHERE aa.level = 'region'
                      AND aa.province_code = :prov AND aa.region_code = :reg
                    ORDER BY aa.national_code LIMIT 1
                ");
                $stmt->execute([
                    ':prov' => $req['requester_province'] ?? '',
                    ':reg' => $req['requester_region'] ?? '',
                ]);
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
                $base['national_code'] = trim($row['national_code'] ?? '');
                $base['full_name']     = trim($row['full_name'] ?? '') ?: $base['national_code'];
                $base['is_assigned']   = (bool)$base['national_code'];
            }
        }

        return $base;
    }

    public function getById() {
        requireMethod('GET');
        $user = requireAuth();
        $nc   = $user['national_code'];
        $id   = (int)getQueryParam('id', 0);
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
                   COALESCE(zr.name, ar.requester_region) AS requester_region_name
            FROM access_requests ar
            LEFT JOIN users u ON u.national_code = ar.requester_national_code
            LEFT JOIN zones zp ON zp.code = ar.requester_province
            LEFT JOIN zones zr ON zr.code = ar.requester_region
            WHERE ar.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) errorResponse('درخواست یافت نشد', 404);

        $row['requester_position']      = $row['requester_position_resolved'] ?? $row['requester_position'];
        $row['requester_unit_des']      = $row['requester_unit_des_resolved'] ?? '';
        $row['requester_province_name'] = $row['requester_province_name'] ?? $row['requester_province'];
        $row['requester_region_name']   = $row['requester_region_name'] ?? $row['requester_region'];

        $allowed = false;
        $reqProv = $row['requester_province'] ?? '';
        $reqReg  = $row['requester_region'] ?? '';

        if ($row['requester_national_code'] === $nc) $allowed = true;
        if (!$allowed && ($row['manager_national_code'] ?? '') === $nc) $allowed = true;

        if (!$allowed) {
            $um = $db->prepare("SELECT 1 FROM user_managers WHERE national_code=:req AND manager_national_code=:nc LIMIT 1");
            $um->execute([':req' => $row['requester_national_code'], ':nc' => $nc]);
            if ($um->fetchColumn()) $allowed = true;
        }

        if (!$allowed) {
            if ((int)($user['is_admin'] ?? 0)) {
                $allowed = true;
            } else {
                $aa = $db->prepare("SELECT level, province_code, region_code FROM admin_assignments WHERE national_code=:nc");
                $aa->execute([':nc' => $nc]);
                foreach ($aa->fetchAll(PDO::FETCH_ASSOC) as $a) {
                    if ($a['level'] === 'headquarter') { $allowed = true; break; }
                    if ($a['level'] === 'province' && $a['province_code'] === $reqProv) { $allowed = true; break; }
                    if ($a['level'] === 'region' && $a['province_code'] === $reqProv && $a['region_code'] === $reqReg) { $allowed = true; break; }
                }
            }
        }

        if (!$allowed && self::isProjectManagerForRequest($db, $row, $nc)) $allowed = true;
        if (!$allowed && self::isSecurityOfficerForRequest($db, $row, $nc)) $allowed = true;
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
        $isRequester     = ($row['requester_national_code'] ?? '') === $nc;
        $securityCanAct  = ($row['status'] ?? '') === 'pending'
            && (int)($row['current_step'] ?? -1) === 2
            && self::isSecurityOfficerForRequest($db, $row, $nc);

        // درخواست‌دهنده نباید نام شخص مسئول حراست را ببیند.
        if ((int)($row['current_step'] ?? -1) === 2 && $isRequester) {
            $currentApprover = [
                'step'          => 2,
                'role_name'     => 'مسئول حراست',
                'national_code' => '',
                'full_name'     => 'حفاظت فناوری مرکز حراست',
                'is_assigned'   => true,
            ];
        // هر مسئول حراست مرتبط باید در فرانت به عنوان تأییدکننده فعلی شناخته شود.
        } elseif ($securityCanAct) {
            $currentApprover = [
                'step'          => 2,
                'role_name'     => 'مسئول حراست',
                'national_code' => $nc,
                'full_name'     => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: $nc,
                'is_assigned'   => true,
            ];
        }

        jsonResponse([
            'status'           => true,
            'data'             => $row,
            'history'          => $hStmt->fetchAll(),
            'current_approver' => $currentApprover,
            'can_act'          => self::canUserAct($db, $row, $nc),
        ]);
    }

    public function doAction() {
        requireMethod('POST');
        $user = requireAuth();
        $nc   = $user['national_code'];
        $b    = getRequestBody();

        $id     = (int)($b['id'] ?? 0);
        $step   = (int)($b['step'] ?? -1);
        $action = trim($b['action'] ?? '');

        if (!$id) errorResponse('شناسه درخواست الزامی است');
        if ($step < 0 || $step > 2) errorResponse('مرحله نامعتبر است');
        if (!in_array($action, ['approved','rejected','returned'], true)) errorResponse('اقدام نامعتبر است');

        $db = getDB();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT * FROM access_requests WHERE id = :id LIMIT 1 FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$req) {
                $db->rollBack();
                errorResponse('درخواست یافت نشد', 404);
            }
            if (($req['status'] ?? '') !== 'pending') {
                $db->rollBack();
                errorResponse('این درخواست قابل اقدام نیست');
            }
            if ((int)($req['current_step'] ?? -1) !== $step) {
                $db->rollBack();
                errorResponse('مرحله ارسالی با مرحله فعلی درخواست مطابقت ندارد');
            }
            if (!self::canUserAct($db, $req, $nc)) {
                $db->rollBack();
                errorResponse('شما مجاز به اقدام روی این درخواست نیستید', 403);
            }

            $roles = ['مدیر بالادستی', 'مدیر پروژه', 'مسئول حراست'];
            $comment = trim($b['comment'] ?? '');
            if (in_array($action, ['rejected','returned'], true) && $comment === '') {
                $db->rollBack();
                errorResponse('توضیحات برای رد یا بازگشت الزامی است');
            }

            $approverName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: $nc;
            $db->prepare("
                INSERT INTO access_request_history
                    (request_id, step, role_name, approver_national_code, approver_name, action, comment)
                VALUES (:rid, :step, :role, :anc, :aname, :action, :comment)
            ")->execute([
                ':rid'     => $id,
                ':step'    => $step,
                ':role'    => $roles[$step],
                ':anc'     => $nc,
                ':aname'   => $approverName,
                ':action'  => $action,
                ':comment' => $comment,
            ]);

            $newStep   = $step;
            $newStatus = 'pending';
            if ($action === 'approved') {
                if ($step < 2) $newStep = $step + 1;
                else $newStatus = 'approved';
            } elseif ($action === 'rejected') {
                $newStatus = 'rejected';
            } else {
                $newStep = max(0, $step - 1);
                if ($step === 0) $newStatus = 'returned';
            }

            $db->prepare("
                UPDATE access_requests
                SET current_step = :step, status = :status
                WHERE id = :id
            ")->execute([':step' => $newStep, ':status' => $newStatus, ':id' => $id]);

            $db->commit();

            try {
                $req['current_step'] = $newStep;
                $req['status']       = $newStatus;
                BaleHelper::notifyAction($req, $action, $approverName, $comment, $newStep, $newStatus);
            } catch (Throwable $e) {}

            jsonResponse([
                'status'         => true,
                'current_step'   => $newStep,
                'request_status' => $newStatus,
                'message'        => 'اقدام با موفقیت ثبت شد',
            ]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}