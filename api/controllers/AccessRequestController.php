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

        $nc = $user['national_code'];

        $db = getDB();
        $db->prepare("
            INSERT INTO access_requests (
                letter_number, letter_date,
                subject, classification_level, access_zone, access_level,
                system_code, system_title, access_role, entry_gateway, username,
                requester_national_code, requester_full_name, requester_personnel_code,
                requester_position, requester_province, requester_region, requester_unit_des, requester_mobile,
                manager_national_code, manager_full_name, manager_position,
                manager_is_manual, status, current_step
            ) VALUES (
                :ln, :ld,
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
            ':rpc'   => trim($b['requester_personnel_code'] ?? '') ?: ($user['personnel_code'] ?? ''),
            ':rpos'  => trim($b['requester_position']      ?? '') ?: ($user['position']       ?? ''),
            ':rprov' => trim($b['requester_province']      ?? '') ?: ($user['province_code']  ?? ''),
            ':rreg'  => trim($b['requester_region']        ?? '') ?: ($user['region_code']    ?? ''),
            ':runit' => trim($b['requester_unit_des']      ?? ''),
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
            ], $letterNumber);
        } catch (Throwable $e) {}

        jsonResponse([
            'status'        => true,
            'id'            => $id,
            'letter_number' => $letterNumber,
            'message'       => 'درخواست با موفقیت ثبت شد',
        ]);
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
        $nc   = $user['national_code'];

        $db = getDB();

        $s0 = $db->prepare("
            SELECT DISTINCT ar.id, ar.letter_number, ar.letter_date, ar.subject,
                   ar.access_zone, ar.system_title, ar.access_role,
                   ar.requester_full_name, ar.status, ar.current_step, ar.created_at
            FROM access_requests ar
            LEFT JOIN user_managers um ON um.national_code = ar.requester_national_code
            WHERE ar.status = 'pending'
              AND ar.current_step = 0
              AND (ar.manager_national_code = :nc OR um.manager_national_code = :nc2)
            ORDER BY ar.created_at DESC
        ");
        $s0->execute([':nc' => $nc, ':nc2' => $nc]);
        $rows = $s0->fetchAll();

        $s1 = $db->prepare("
            SELECT DISTINCT ar.id, ar.letter_number, ar.letter_date, ar.subject,
                   ar.access_zone, ar.system_title, ar.access_role,
                   ar.requester_full_name, ar.status, ar.current_step, ar.created_at
            FROM access_requests ar
            JOIN system_managers sm ON sm.system_code = ar.system_code
            WHERE ar.status = 'pending'
              AND ar.current_step = 1
              AND sm.national_code = :nc
              AND (
                (sm.zone_type = 'headquarter')
                OR (sm.zone_type = 'province' AND sm.province_code = ar.requester_province)
                OR (sm.zone_type = 'region' AND sm.province_code = ar.requester_province AND sm.region_code = ar.requester_region)
              )
            ORDER BY ar.created_at DESC
        ");
        $s1->execute([':nc' => $nc]);
        $rows = array_merge($rows, $s1->fetchAll());

        $s2 = $db->prepare("
            SELECT ar.id, ar.letter_number, ar.letter_date, ar.subject,
                   ar.access_zone, ar.system_title, ar.access_role,
                   ar.requester_full_name, ar.status, ar.current_step, ar.created_at
            FROM access_requests ar
            JOIN security_officers so ON so.zone_type = ar.access_zone
            WHERE ar.status = 'pending'
              AND ar.current_step = 2
              AND so.national_code = :nc
              AND (so.province = '' OR so.province = ar.requester_province)
              AND (so.region   = '' OR so.region   = ar.requester_region)
            ORDER BY ar.created_at DESC
        ");
        $s2->execute([':nc' => $nc]);
        $rows = array_merge($rows, $s2->fetchAll());

        jsonResponse(['status' => true, 'data' => $rows]);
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

        $stmt = $db->prepare("
            SELECT ar.*,
                   COALESCE(NULLIF(ar.requester_position,''), u.position) AS requester_position_resolved,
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

        jsonResponse([
            'status'  => true,
            'data'    => $row,
            'history' => $hStmt->fetchAll(),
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
