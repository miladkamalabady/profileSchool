<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class AdminController {

    // ==========================================================
    // ── اطلاعات ادمینی کاربر جاری ──
    // ==========================================================

    // GET /Admin/GetMyAdminInfo
    public function getMyAdminInfo() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db     = getDB();

        $assignments = [];
        if (!$caller['is_superadmin']) {
            $zoneStmt = $db->prepare('SELECT name FROM zones WHERE code = :code LIMIT 1');
            foreach ($caller['assignments'] as $a) {
                $entry = $a;
                $entry['province_name'] = '';
                $entry['region_name'] = '';
                if (!empty($a['province_code'])) {
                    $zoneStmt->execute([':code' => $a['province_code']]);
                    $entry['province_name'] = $zoneStmt->fetchColumn() ?: '';
                }
                if (!empty($a['region_code'])) {
                    $zoneStmt->execute([':code' => $a['region_code']]);
                    $entry['region_name'] = $zoneStmt->fetchColumn() ?: '';
                }
                $assignments[] = $entry;
            }
        }

        jsonResponse([
            'status' => true,
            'data'   => [
                'is_superadmin' => $caller['is_superadmin'],
                'national_code' => $caller['nc'],
                'assignments'   => $assignments,
            ],
        ]);
    }

    // ==========================================================
    // ── مدیریت تخصیص ادمین ──
    // ==========================================================

    // GET /Admin/GetAdminAssignments
    public function getAdminAssignments() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db     = getDB();

        // فیلتر بر اساس سطح کاربر جاری
        $where  = '1=1';
        $params = [];

        if (!$caller['is_superadmin']) {
            $conds = [];
            foreach ($caller['assignments'] as $idx => $a) {
                if ($a['level'] === 'headquarter') {
                    $conds[] = "aa.level IN ('province','region')";
                } elseif ($a['level'] === 'province') {
                    $k = ':pv' . $idx;
                    $conds[] = "(aa.level = 'region' AND aa.province_code = $k)";
                    $params[$k] = $a['province_code'];
                }
            }
            if (!$conds) {
                jsonResponse(['status' => true, 'data' => []]);
                return;
            }
            $where = '(' . implode(' OR ', $conds) . ')';
        }

        $stmt = $db->prepare("
            SELECT aa.id, aa.national_code, aa.level, aa.province_code, aa.region_code, aa.created_at,
                   CONCAT(u.first_name,' ',u.last_name) AS full_name, u.position,
                   zp.name AS province_name, zr.name AS region_name
            FROM admin_assignments aa
            LEFT JOIN users  u  ON u.national_code = aa.national_code
            LEFT JOIN zones  zp ON zp.code = aa.province_code
            LEFT JOIN zones  zr ON zr.code = aa.region_code
            WHERE $where
            ORDER BY FIELD(aa.level,'headquarter','province','region'), zp.name, zr.name, u.last_name
        ");
        $stmt->execute($params);
        jsonResponse(['status' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // GET /Admin/FindUserByNationalCode?national_code=...
    // Lookup only; never issues a login token or changes the selected user's session.
    public function findUserByNationalCode() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $nc = trim((string)($_GET['national_code'] ?? ''));
        if (!preg_match('/^[0-9]{10}$/', $nc)) errorResponse('کد ملی باید ۱۰ رقم باشد');
        $stmt = getDB()->prepare("
            SELECT national_code, CONCAT(first_name, ' ', last_name) AS full_name,
                   position, province_code, region_code
            FROM users WHERE national_code = :nc LIMIT 1
        ");
        $stmt->execute([':nc' => $nc]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) errorResponse('کاربری با این کد ملی یافت نشد', 404);

        if (!$caller['is_superadmin']) {
            $allowed = false;
            foreach ($caller['assignments'] as $a) {
                if ($a['level'] === 'headquarter'
                    || ($a['level'] === 'province' && $a['province_code'] === $user['province_code'])
                    || ($a['level'] === 'region' && $a['province_code'] === $user['province_code']
                        && $a['region_code'] === $user['region_code'])) {
                    $allowed = true;
                    break;
                }
            }
            if (!$allowed) errorResponse('کاربر در حوزه دسترسی شما نیست', 403);
        }
        jsonResponse(['status' => true, 'user' => $user]);
    }

    // POST /Admin/SetAdminAssignment
    // body: {national_code, level, province_code?, region_code?}
    public function setAdminAssignment() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc    = trim($b['national_code'] ?? '');
        $level = trim($b['level']         ?? '');
        $prov  = trim($b['province_code'] ?? '');
        $reg   = trim($b['region_code']   ?? '');

        if (!preg_match('/^\d{10}$/', $nc))                          errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!in_array($level, ['headquarter','province','region']))   errorResponse('سطح نامعتبر است');
        if ($level === 'province' && !$prov)                          errorResponse('کد استان الزامی است');
        if ($level === 'region'   && (!$prov || !$reg))               errorResponse('کد استان و منطقه الزامی است');

        // سطح ستاد فقط توسط سوپر ادمین قابل تخصیص است
        if ($level === 'headquarter' && !$caller['is_superadmin'])    errorResponse('تخصیص ادمین ستاد فقط توسط سوپر ادمین', 403);

        if (!callerCanAssignAdmin($caller, $level, $prov, $reg))      errorResponse('مجاز به تخصیص این سطح نیستید', 403);

        $db = getDB();
        $u  = $db->prepare("SELECT national_code, province_code, region_code FROM users WHERE national_code = :nc LIMIT 1");
        $u->execute([':nc' => $nc]);
        $targetUser = $u->fetch(PDO::FETCH_ASSOC);
        if (!$targetUser) errorResponse('کاربر یافت نشد', 404);

        // Match the lookup's scope check, including direct API requests.
        if (!$caller['is_superadmin']) {
            $targetAllowed = false;
            foreach ($caller['assignments'] as $a) {
                if ($a['level'] === 'headquarter'
                    || ($a['level'] === 'province'
                        && $a['province_code'] === $targetUser['province_code'])
                    || ($a['level'] === 'region'
                        && $a['province_code'] === $targetUser['province_code']
                        && $a['region_code'] === $targetUser['region_code'])) {
                    $targetAllowed = true;
                    break;
                }
            }
            if (!$targetAllowed) errorResponse('کاربر در حوزه دسترسی شما نیست', 403);
        }

        $chk = $db->prepare("SELECT id FROM admin_assignments WHERE national_code=:nc AND level=:level AND province_code=:prov AND region_code=:reg LIMIT 1");
        $chk->execute([':nc' => $nc, ':level' => $level, ':prov' => $prov, ':reg' => $reg]);
        if ($chk->fetch()) errorResponse('این کاربر قبلاً همین نقش ادمین را دارد');

        $db->prepare("
            INSERT INTO admin_assignments (national_code, level, province_code, region_code, assigned_by)
            VALUES (:nc, :level, :prov, :reg, :by)
        ")->execute([':nc' => $nc, ':level' => $level, ':prov' => $prov, ':reg' => $reg, ':by' => $caller['nc']]);

        jsonResponse(['status' => true, 'message' => 'نقش ادمین تخصیص داده شد']);
    }

    // POST /Admin/RemoveAdminAssignment
    // body: {national_code, level, province_code?, region_code?}
    public function removeAdminAssignment() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc    = trim($b['national_code'] ?? '');
        $level = trim($b['level']         ?? '');
        $prov  = trim($b['province_code'] ?? '');
        $reg   = trim($b['region_code']   ?? '');

        if ($level === 'headquarter' && !$caller['is_superadmin']) errorResponse('حذف ادمین ستاد فقط توسط سوپر ادمین', 403);
        if (!callerCanAssignAdmin($caller, $level, $prov, $reg))   errorResponse('مجاز به حذف این سطح نیستید', 403);

        getDB()->prepare("
            DELETE FROM admin_assignments
            WHERE national_code=:nc AND level=:level AND province_code=:prov AND region_code=:reg
        ")->execute([':nc' => $nc, ':level' => $level, ':prov' => $prov, ':reg' => $reg]);

        jsonResponse(['status' => true, 'message' => 'نقش ادمین حذف شد']);
    }

    // ==========================================================
    // ── کاربران ──
    // ==========================================================

    // GET /Admin/GetAllUsers
    public function getAllUsers() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db = getDB();

        $userWhere = '1=1';
        $userParams = [];
        if (!$caller['is_superadmin']) {
            $scopes = [];
            foreach ($caller['assignments'] as $i => $a) {
                if ($a['level'] === 'headquarter') {
                    $scopes = ['1=1'];
                    $userParams = [];
                    break;
                }
                if ($a['level'] === 'province') {
                    $key = ':user_prov_' . $i;
                    $scopes[] = 'u.province_code = ' . $key;
                    $userParams[$key] = $a['province_code'];
                } elseif ($a['level'] === 'region') {
                    $p = ':user_rprov_' . $i;
                    $g = ':user_reg_' . $i;
                    $scopes[] = '(u.province_code = ' . $p . ' AND u.region_code = ' . $g . ')';
                    $userParams[$p] = $a['province_code'];
                    $userParams[$g] = $a['region_code'];
                }
            }
            $userWhere = $scopes ? '(' . implode(' OR ', $scopes) . ')' : '0=1';
        }



        // همه کاربران برای همه سطوح ادمین — مجوز عملیات (PM/SO) server-side کنترل می‌شود
        $stmt = $db->prepare("
            SELECT u.id, u.national_code,
                   CONCAT(u.first_name,' ',u.last_name) AS full_name,
                   u.first_name, u.last_name, u.position, u.personnel_code,
                   u.province_code, u.region_code, mobile, u.is_admin, u.last_login,
                   COALESCE(zp.name, u.province_code) AS province_name,
                   COALESCE(zr.name, u.region_code)   AS region_name,
                   location
            FROM users u
            LEFT JOIN zones zp ON zp.code = u.province_code
            LEFT JOIN zones zr ON zr.code = u.region_code
            WHERE $userWhere
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute($userParams);
        $users = $stmt->fetchAll();

        // مدیران پروژه از system_managers
        $pmRows = $db->query("
            SELECT sm.system_code, s.name AS system_name, sm.national_code,
                   sm.zone_type, sm.province_code, sm.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM system_managers sm
            LEFT JOIN systems s  ON s.code  = sm.system_code
            LEFT JOIN zones   zp ON zp.code = sm.province_code
            LEFT JOIN zones   zr ON zr.code = sm.region_code
        ")->fetchAll(PDO::FETCH_ASSOC);

        $pmMap    = [];
        $zoneLabel = ['headquarter' => 'ستاد', 'province' => 'استان', 'region' => 'منطقه'];
        foreach ($pmRows as $pm) {
            $loc = array_filter([$pm['province_name'], $pm['region_name']]);
            $pmMap[$pm['national_code']][] = [
                'type'         => 'project_manager',
                'label'        => 'مدیر پروژه ' . ($zoneLabel[$pm['zone_type']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone'         => $pm['zone_type'],
                'province_code'=> $pm['province_code'],
                'region_code'  => $pm['region_code'],
                'system'       => $pm['system_name'],
                'system_code'  => $pm['system_code'],
            ];
        }

        // مسئولین حراست
        $soRows = $db->query("
            SELECT so.national_code, so.zone_type, so.province, so.region,
                   zp.name AS province_name, zr.name AS region_name
            FROM security_officers so
            LEFT JOIN zones zp ON zp.code = so.province
            LEFT JOIN zones zr ON zr.code = so.region
        ")->fetchAll(PDO::FETCH_ASSOC);

        $soMap    = [];
        $soLabel  = ['region' => 'منطقه', 'province' => 'استان', 'headquarter' => 'ستاد'];
        foreach ($soRows as $so) {
            $loc = array_filter([$so['province_name'] ?? $so['province'], $so['region_name'] ?? $so['region']]);
            $soMap[$so['national_code']][] = [
                'type'     => 'security',
                'label'    => 'مسئول حراست ' . ($soLabel[$so['zone_type']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone'     => $so['zone_type'],
                'province' => $so['province'] ?? '',
                'region'   => $so['region']   ?? '',
            ];
        }

        // ادمین‌های تخصیصی
        $adminRows = $db->query("
            SELECT aa.national_code, aa.level, aa.province_code, aa.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM admin_assignments aa
            LEFT JOIN zones zp ON zp.code = aa.province_code
            LEFT JOIN zones zr ON zr.code = aa.region_code
        ")->fetchAll(PDO::FETCH_ASSOC);

        $adminMap   = [];
        $adminLabel = ['headquarter' => 'ادمین ستاد', 'province' => 'ادمین استان', 'region' => 'ادمین منطقه'];
        foreach ($adminRows as $ar) {
            $loc = array_filter([$ar['province_name'], $ar['region_name']]);
            $adminMap[$ar['national_code']][] = [
                'type'         => 'admin_' . $ar['level'],
                'label'        => ($adminLabel[$ar['level']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'level'        => $ar['level'],
                'province_code'=> $ar['province_code'],
                'region_code'  => $ar['region_code'],
                'province_name'=> $ar['province_name'] ?? '',
                'region_name'  => $ar['region_name']   ?? '',
            ];
        }

        foreach ($users as &$r) {
            $r['is_admin'] = (bool)$r['is_admin'];
            $nc     = $r['national_code'];
            $roles  = [];
            if ($r['is_admin'])          $roles[] = ['type' => 'superadmin',     'label' => 'سوپر ادمین'];
            if (isset($adminMap[$nc]))   $roles   = array_merge($roles, $adminMap[$nc]);
            if (isset($pmMap[$nc]))      $roles   = array_merge($roles, $pmMap[$nc]);
            if (isset($soMap[$nc]))      $roles   = array_merge($roles, $soMap[$nc]);
            if (empty($roles))           $roles[] = ['type' => 'user', 'label' => 'کاربر عادی'];
            $r['roles'] = $roles;
        }

        jsonResponse(['status' => true, 'data' => $users]);
    }

    // ==========================================================
    // ── درخواست‌ها ──
    // ==========================================================

    // GET /Admin/GetAllRequests
    // query: search?, status?, system_code?, access_role?, date_from?, date_to?, page?, page_size?
    public function getAllRequests() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db = getDB();

        $search    = trim($_GET['search']      ?? '');
        $status    = trim($_GET['status']      ?? '');
        $systemCode= trim($_GET['system_code'] ?? '');
        $accessRole= trim($_GET['access_role'] ?? '');
        $dateFrom  = trim($_GET['date_from']   ?? ''); // YYYY-MM-DD (میلادی)
        $dateTo    = trim($_GET['date_to']     ?? ''); // YYYY-MM-DD (میلادی)
        $page      = max(1, (int)($_GET['page']      ?? 1));
        $pageSize  = (int)($_GET['page_size'] ?? 10);
        $pageSize  = $pageSize > 0 ? min($pageSize, 100) : 10; // حداکثر ۱۰۰ رکورد در هر درخواست

        // فیلتر دسترسی ادمین بر اساس سطح
        $conds  = [];
        $params = [];

        if (!$caller['is_superadmin']) {
            $hasHQ = false;
            foreach ($caller['assignments'] as $a) {
                if ($a['level'] === 'headquarter') { $hasHQ = true; break; }
            }
            if (!$hasHQ) {
                $scopeConds = [];
                foreach ($caller['assignments'] as $idx => $a) {
                    if ($a['level'] === 'province') {
                        $kp = ':prov' . $idx;
                        $scopeConds[] = "ar.requester_province = $kp";
                        $params[$kp] = $a['province_code'];
                    } elseif ($a['level'] === 'region') {
                        $kp = ':rprov' . $idx;
                        $kr = ':rreg'  . $idx;
                        $scopeConds[] = "(ar.requester_province = $kp AND ar.requester_region = $kr)";
                        $params[$kp] = $a['province_code'];
                        $params[$kr] = $a['region_code'];
                    }
                }
                if (!$scopeConds) {
                    jsonResponse(['status' => true, 'data' => [], 'total' => 0, 'page' => $page, 'page_size' => $pageSize, 'total_pages' => 1]);
                    return;
                }
                $conds[] = '(' . implode(' OR ', $scopeConds) . ')';
            }
        }

        // جستجو (نام کاربر، کد ملی، سامانه) — از دیتابیس
        if ($search !== '') {
            $conds[] = "(
                CONCAT(u.first_name,' ',u.last_name) LIKE :search1
                OR ar.requester_full_name LIKE :search2
                OR ar.requester_national_code LIKE :search3
                OR s.name LIKE :search4
                OR ar.system_title LIKE :search5
            )";
            $like = '%' . $search . '%';
            $params[':search1'] = $like;
            $params[':search2'] = $like;
            $params[':search3'] = $like;
            $params[':search4'] = $like;
            $params[':search5'] = $like;
        }

        if ($status === 'pending_supervisor') {
            $conds[] = "ar.status = 'pending' AND ar.current_step = 0";
        } elseif ($status === 'pending_project_manager') {
            $conds[] = "ar.status = 'pending' AND ar.current_step = 1";
        } elseif ($status === 'approved_supervisor') {
            $conds[] = "ar.current_step >= 1";
        } elseif ($status === 'approved_project_manager') {
            $conds[] = "ar.current_step >= 2";
        } elseif ($status !== '') {
            if (!in_array($status, ['pending', 'approved', 'rejected', 'returned', 'cancelled'], true)) {
                errorResponse('وضعیت نامعتبر است');
            }
            $conds[] = 'ar.status = :status';
            $params[':status'] = $status;
        }
        if ($systemCode !== '') {
            $conds[] = 'ar.system_code = :system_code';
            $params[':system_code'] = $systemCode;
        }
        if ($accessRole !== '') {
            $conds[] = 'ar.access_role = :access_role';
            $params[':access_role'] = $accessRole;
        }
        if ($dateFrom !== '') {
            $conds[] = 'ar.created_at >= :date_from';
            $params[':date_from'] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $conds[] = 'ar.created_at <= :date_to';
            $params[':date_to'] = $dateTo . ' 23:59:59';
        }

        $where = $conds ? implode(' AND ', $conds) : '1=1';

        // شمارش کل رکوردها (برای صفحه‌بندی)
        $countStmt = $db->prepare("
            SELECT COUNT(*)
            FROM access_requests ar
            LEFT JOIN users   u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            WHERE $where
        ");
        $countStmt->execute($params);
        $total      = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $pageSize));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $pageSize;

        // شمار درخواست‌ها به تفکیک وضعیت — برای کارت‌های آمار
        $statusStmt = $db->prepare("
            SELECT ar.status, COUNT(*) AS cnt
            FROM access_requests ar
            LEFT JOIN users   u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            WHERE $where
            GROUP BY ar.status
        ");
        $statusStmt->execute($params);
        $statusCounts = [];
        foreach ($statusStmt->fetchAll(PDO::FETCH_ASSOC) as $sc) {
            $statusCounts[$sc['status']] = (int)$sc['cnt'];
        }

        // نمودار میزان درخواست‌ها بر اساس سامانه — بر اساس همان فیلترها، مستقل از صفحه‌بندی
        $chartStmt = $db->prepare("
            SELECT COALESCE(s.name, ar.system_title, 'نامشخص') AS system_name, COUNT(*) AS cnt
            FROM access_requests ar
            LEFT JOIN users   u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            WHERE $where
            GROUP BY system_name
            ORDER BY cnt DESC
        ");
        $chartStmt->execute($params);
        $chart = $chartStmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $db->prepare("
            SELECT ar.*,
                   CONCAT(u.first_name,' ',u.last_name) AS user_full_name,
                   s.name AS system_name
            FROM access_requests ar
            LEFT JOIN users   u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            WHERE $where
            ORDER BY ar.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // پرکردن اطلاعات کارتابل
        $pmStmt = $db->prepare("
            SELECT sm.national_code, CONCAT(u.first_name,' ',u.last_name) AS fn
            FROM system_managers sm
            LEFT JOIN users u ON u.national_code = sm.national_code
            WHERE sm.system_code = :sc AND sm.zone_type = :zt
              AND sm.province_code = :prov AND sm.region_code = :reg
            LIMIT 1
        ");
        $soStmt = $db->prepare("
            SELECT so.national_code, CONCAT(u.first_name,' ',u.last_name) AS fn
            FROM security_officers so
            LEFT JOIN users u ON u.national_code = so.national_code
            WHERE so.zone_type = :zone
              AND (so.province = '' OR so.province = :prov)
              AND (so.region   = '' OR so.region   = :reg)
            ORDER BY LENGTH(so.province) DESC, LENGTH(so.region) DESC
            LIMIT 1
        ");

        foreach ($rows as &$r) {
            $r['inbox_holder_nc']   = null;
            $r['inbox_holder_name'] = null;
            $r['inbox_step_label']  = null;
            if ($r['status'] !== 'pending') continue;

            $step    = (int)$r['current_step'];
            $zone    = $r['access_zone'] ?? '';
            $reqProv = $r['requester_province'] ?? '';
            $reqReg  = $r['requester_region']   ?? '';

            if ($step === 0) {
                $mnc = $r['manager_national_code'] ?? null;
                if ($mnc) {
                    $um = $db->prepare("SELECT CONCAT(first_name,' ',last_name) AS fn FROM users WHERE national_code=:nc LIMIT 1");
                    $um->execute([':nc' => $mnc]);
                    $ur = $um->fetch();
                    $r['inbox_holder_nc']   = $mnc;
                    $r['inbox_holder_name'] = $ur['fn'] ?? $mnc;
                    $r['inbox_step_label']  = 'مدیر بالادستی';
                }
            } elseif ($step === 1) {
                $found = null;
                foreach (['region' => [$reqProv, $reqReg], 'province' => [$reqProv, ''], 'headquarter' => ['', '']] as $zt => $loc) {
                    $pmStmt->execute([':sc' => $r['system_code'], ':zt' => $zt, ':prov' => $loc[0], ':reg' => $loc[1]]);
                    $found = $pmStmt->fetch();
                    if ($found) break;
                }
                if ($found) {
                    $r['inbox_holder_nc']   = $found['national_code'];
                    $r['inbox_holder_name'] = $found['fn'] ?: $found['national_code'];
                    $r['inbox_step_label']  = 'مدیر پروژه';
                }
            } elseif ($step === 2) {
                $soStmt->execute([':zone' => $zone, ':prov' => $reqProv, ':reg' => $reqReg]);
                $sr = $soStmt->fetch();
                if ($sr) {
                    $r['inbox_holder_nc']   = $sr['national_code'];
                    $r['inbox_holder_name'] = $sr['fn'] ?: $sr['national_code'];
                    $r['inbox_step_label']  = 'مسئول حراست';
                }
            }
        }

        jsonResponse([
            'status'      => true,
            'data'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'page_size'   => $pageSize,
            'total_pages' => $totalPages,
            'chart'         => $chart,
            'status_counts' => $statusCounts,
        ]);
    }

    // GET /Admin/GetRequestFilterOptions
    // گزینه‌های فیلتر سامانه و نقش برای کارتابل گزارش‌ها
    public function getRequestFilterOptions() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db = getDB();

        $scope = '1=1';
        $params = [];
        if (!$caller['is_superadmin']) {
            $conditions = [];
            foreach ($caller['assignments'] as $i => $a) {
                if ($a['level'] === 'headquarter') {
                    $conditions = ['1=1'];
                    $params = [];
                    break;
                }
                if ($a['level'] === 'province') {
                    $key = ':pv' . $i;
                    $conditions[] = 'ar.requester_province = ' . $key;
                    $params[$key] = $a['province_code'];
                } elseif ($a['level'] === 'region') {
                    $p = ':rp' . $i;
                    $g = ':rg' . $i;
                    $conditions[] = '(ar.requester_province = ' . $p . ' AND ar.requester_region = ' . $g . ')';
                    $params[$p] = $a['province_code'];
                    $params[$g] = $a['region_code'];
                }
            }
            $scope = $conditions ? '(' . implode(' OR ', $conditions) . ')' : '0=1';
        }

        $stmt = $db->prepare("
            SELECT DISTINCT s.code, s.name
            FROM access_requests ar
            JOIN systems s ON s.code = ar.system_code
            WHERE $scope
            ORDER BY s.name
        ");
        $stmt->execute($params);
        $systems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $db->prepare("
            SELECT DISTINCT ar.access_role
            FROM access_requests ar
            WHERE $scope
              AND ar.access_role IS NOT NULL AND ar.access_role <> ''
            ORDER BY ar.access_role
        ");
        $stmt->execute($params);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        jsonResponse(['status' => true, 'systems' => $systems, 'roles' => $roles]);
    }

    // GET /Admin/GetRequestDetail?id=xxx
    public function getRequestDetail() {
        requireMethod('GET');
        $caller = requireAnyAdmin();

        $id = (int)($_GET['id'] ?? 0);
        if (!$id) errorResponse('شناسه درخواست الزامی است');
        $db = getDB();

        $stmt = $db->prepare("
            SELECT ar.*,
                   CONCAT(u.first_name,' ',u.last_name) AS user_full_name,
                   COALESCE(NULLIF(ar.requester_position,''), u.position) AS requester_position_resolved,
                   s.name AS system_name,ar.automation_letter_date ,ar.automation_letter_number,
                   COALESCE(zp.name, ar.requester_province) AS requester_province_name,
                   COALESCE(zr.name, ar.requester_region)   AS requester_region_name
            FROM access_requests ar
            LEFT JOIN users   u  ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s  ON s.code = ar.system_code
            LEFT JOIN zones   zp ON zp.code = ar.requester_province
            LEFT JOIN zones   zr ON zr.code = ar.requester_region
            WHERE ar.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) errorResponse('درخواست یافت نشد', 404);
        if (!$caller['is_superadmin']) {
            $authorized = false;
            foreach ($caller['assignments'] as $a) {
                if ($a['level'] === 'headquarter') {
                    $authorized = true;
                    break;
                }
                if ($a['level'] === 'province'
                    && $a['province_code'] === ($row['requester_province'] ?? '')) {
                    $authorized = true;
                    break;
                }
                if ($a['level'] === 'region'
                    && $a['province_code'] === ($row['requester_province'] ?? '')
                    && $a['region_code'] === ($row['requester_region'] ?? '')) {
                    $authorized = true;
                    break;
                }
            }
            if (!$authorized) errorResponse('دسترسی به درخواست مجاز نیست', 403);
        }

        $row['requester_position'] = $row['requester_position_resolved'] ?? $row['requester_position'];
        $row['requester_province'] = $row['requester_province_name'];
        $row['requester_region']   = $row['requester_region_name'];

        $hStmt = $db->prepare("
            SELECT * FROM (
                SELECT step, role_name, approver_national_code, approver_name, action, comment, created_at
                FROM access_request_history
                WHERE request_id = :id
                ORDER BY created_at DESC
                LIMIT 100
            ) t
            ORDER BY created_at ASC
        ");
        $hStmt->execute([':id' => $id]);

        jsonResponse(['status' => true, 'data' => $row, 'history' => $hStmt->fetchAll()]);
    }

    // ==========================================================
    // ── نقش‌های سامانه (سوپر ادمین) ──
    // ==========================================================

    public function getAllRoles() {
        requireMethod('GET');
        requireAnyAdmin();
        $stmt = getDB()->prepare("
            SELECT sr.id, sr.system_code, s.name AS system_name, sr.role_name, sr.is_active
            FROM system_roles sr
            LEFT JOIN systems s ON s.code = sr.system_code
            ORDER BY s.name, sr.role_name
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) $r['is_active'] = (bool)$r['is_active'];
        jsonResponse(['status' => true, 'data' => $rows]);
    }

    public function createRole() {
        requireMethod('POST');
        requireAdmin();
        $b          = getRequestBody();
        $systemCode = trim($b['system_code'] ?? $b['systemCode'] ?? '');
        $systemId   = (int)($b['systemId'] ?? 0);
        $roleName   = trim($b['name'] ?? $b['role_name'] ?? '');
        if (!$roleName) errorResponse('نام نقش الزامی است');
        $db = getDB();
        if (!$systemCode && $systemId) {
            $s = $db->prepare("SELECT code FROM systems WHERE id = :id LIMIT 1");
            $s->execute([':id' => $systemId]);
            $sys = $s->fetch();
            if ($sys) $systemCode = $sys['code'];
        }
        if (!$systemCode) errorResponse('کد سامانه الزامی است');
        $db->prepare("INSERT INTO system_roles (system_code, role_name, is_active) VALUES (:code, :name, 1)")
           ->execute([':code' => $systemCode, ':name' => $roleName]);
        $id = (int)$db->lastInsertId();
        jsonResponse(['status' => true, 'data' => ['id' => $id, 'system_code' => $systemCode, 'role_name' => $roleName, 'is_active' => true]]);
    }

    public function updateRole(int $id) {
        requireAdmin();
        $b = getRequestBody();
        $roleName = trim($b['name'] ?? $b['role_name'] ?? '');
        if (!$roleName) errorResponse('نام نقش الزامی است');
        getDB()->prepare("UPDATE system_roles SET role_name = :name WHERE id = :id")->execute([':name' => $roleName, ':id' => $id]);
        jsonResponse(['status' => true, 'message' => 'نقش به‌روز شد']);
    }

    public function deleteRole(int $id) {
        requireAdmin();
        getDB()->prepare("DELETE FROM system_roles WHERE id = :id")->execute([':id' => $id]);
        jsonResponse(['status' => true, 'message' => 'نقش حذف شد']);
    }

    // ==========================================================
    // ── مدیر پروژه (system_managers) ──
    // ==========================================================

    // POST /Admin/SetProjectManager
    // body: {national_code, system_code, zone_type, province_code?, region_code?}
    public function setProjectManager() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $code = trim($b['system_code']   ?? '');
        $zone = trim($b['zone_type']     ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code']   ?? '');

        if (!in_array($zone, ['headquarter','province','region'])) errorResponse('حوزه نامعتبر است');
        if (!$code)                                                 errorResponse('کد سامانه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))                        errorResponse('کدملی باید ۱۰ رقم باشد');
        if ($zone === 'province' && !$prov)                         errorResponse('کد استان الزامی است');
        if ($zone === 'region'   && (!$prov || !$reg))              errorResponse('کد استان و منطقه الزامی است');

        if (!callerCanManageZone($caller, $zone, $prov, $reg))     errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db  = getDB();
        $chk = $db->prepare("SELECT national_code FROM system_managers WHERE system_code=:sc AND zone_type=:zt AND province_code=:prov AND region_code=:reg LIMIT 1");
        $chk->execute([':sc' => $code, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);
        if ($existing = $chk->fetch()) {
            if ($existing['national_code'] === $nc)
                errorResponse('این کاربر قبلاً مدیر پروژه این سامانه در همین حوزه است');
            errorResponse('یک مدیر پروژه برای این سامانه و حوزه قبلاً تعیین شده است. ابتدا آن را حذف کنید');
        }

        $db->prepare("
            INSERT INTO system_managers (system_code, national_code, zone_type, province_code, region_code)
            VALUES (:sc, :nc, :zt, :prov, :reg)
        ")->execute([':sc' => $code, ':nc' => $nc, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه تنظیم شد']);
    }

    // POST /Admin/RemoveProjectManager
    // body: {system_code, zone_type, province_code?, region_code?}
    public function removeProjectManager() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $code = trim($b['system_code']   ?? '');
        $zone = trim($b['zone_type']     ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code']   ?? '');

        if (!in_array($zone, ['headquarter','province','region'])) errorResponse('حوزه نامعتبر است');
        if (!callerCanManageZone($caller, $zone, $prov, $reg))     errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        getDB()->prepare("
            DELETE FROM system_managers WHERE system_code=:sc AND zone_type=:zt AND province_code=:prov AND region_code=:reg
        ")->execute([':sc' => $code, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه حذف شد']);
    }

    // ==========================================================
    // ── تنظیم منطقه/استان کاربر ──
    // ==========================================================

    // POST /Admin/SetUserZone
    // body: {national_code, province_code, region_code}
    public function setUserZone() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code']   ?? '');

        if (!preg_match('/^\d{10}$/', $nc)) errorResponse('کدملی باید ۱۰ رقم باشد');

        // ادمین فقط می‌تواند منطقه‌ای را ثبت کند که مجاز به مدیریتش است
        $zoneType = $reg ? 'region' : ($prov ? 'province' : 'headquarter');
        if (!callerCanManageZone($caller, $zoneType, $prov, $reg))
            errorResponse('مجاز به تنظیم این منطقه نیستید', 403);

        $db = getDB();
        $u  = $db->prepare("SELECT id FROM users WHERE national_code = :nc LIMIT 1");
        $u->execute([':nc' => $nc]);
        if (!$u->fetch()) errorResponse('کاربر یافت نشد', 404);

        $db->prepare("
            UPDATE users SET province_code = :pc, region_code = :rc
            WHERE national_code = :nc
        ")->execute([':pc' => $prov, ':rc' => $reg, ':nc' => $nc]);

        jsonResponse(['status' => true, 'message' => 'منطقه کاربر ثبت شد',
            'province_code' => $prov, 'region_code' => $reg]);
    }

    // ==========================================================
    // ── مناطق و استان‌ها ──
    // ==========================================================

    // GET /Admin/GetProvinces
    public function getProvinces() {
        requireMethod('GET');
        requireAnyAdmin();
        $stmt = getDB()->query("SELECT code, name FROM zones WHERE code LIKE '%00' ORDER BY name");
        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    // GET /Admin/GetRegions?province_code=1100
    // اداری‌کل استان هم در لیست مناطق برمی‌گردد
    public function getRegions() {
        requireMethod('GET');
        requireAnyAdmin();

        $provCode = trim($_GET['province_code'] ?? '');
        if ($provCode) {
            $prefix = substr($provCode, 0, -2);
            $stmt   = getDB()->prepare("
                SELECT code, name FROM zones
                WHERE code = :prov_code
                   OR (code LIKE :prefix AND code NOT LIKE '%00')
                ORDER BY code
            ");
            $stmt->execute([':prov_code' => $provCode, ':prefix' => $prefix . '%']);
        } else {
            $stmt = getDB()->query("SELECT code, name FROM zones ORDER BY code");
        }
        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    // ==========================================================
    // ── مسئول حراست ──
    // ==========================================================

    // POST /Admin/SetSecurityOfficer
    public function setSecurityOfficer() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc       = trim($b['national_code'] ?? '');
        $zone     = trim($b['zone_type']     ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region','province','headquarter']))    errorResponse('حوزه نامعتبر است');
        if ($zone === 'province' && !$province)                       errorResponse('انتخاب استان الزامی است');
        if ($zone === 'region'   && (!$province || !$region))         errorResponse('انتخاب استان و منطقه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))                          errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!callerCanManageZone($caller, $zone, $province, $region)) errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db  = getDB();
        $chk = $db->prepare("SELECT national_code FROM security_officers WHERE zone_type=:zone AND province=:prov AND region=:reg LIMIT 1");
        $chk->execute([':zone' => $zone, ':prov' => $province, ':reg' => $region]);
        if ($existing = $chk->fetch()) {
            if ($existing['national_code'] === $nc)
                errorResponse('این کاربر قبلاً مسئول حراست این حوزه است');
            errorResponse('یک مسئول حراست برای این حوزه قبلاً تعیین شده است. ابتدا آن را حذف کنید');
        }

        $db->prepare("
            INSERT INTO security_officers (zone_type, province, region, national_code)
            VALUES (:zone, :prov, :reg, :nc)
        ")->execute([':zone' => $zone, ':prov' => $province, ':reg' => $region, ':nc' => $nc]);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست تنظیم شد']);
    }

    // POST /Admin/RemoveSecurityOfficer
    public function removeSecurityOfficer() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $zone     = trim($b['zone_type']     ?? '');
        $nc       = trim($b['national_code'] ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region','province','headquarter']))     errorResponse('حوزه نامعتبر است');
        if (!callerCanManageZone($caller, $zone, $province, $region))  errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $sql    = 'DELETE FROM security_officers WHERE zone_type=:zone AND province=:prov AND region=:reg';
        $params = [':zone' => $zone, ':prov' => $province, ':reg' => $region];
        if ($nc) { $sql .= ' AND national_code=:nc'; $params[':nc'] = $nc; }
        getDB()->prepare($sql)->execute($params);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست حذف شد']);
    }

    // ==========================================================
    // ── سوپر ادمین — تغییر وضعیت ادمین سیستم ──
    // ==========================================================

    // POST /Admin/UpdateUserRoles
    public function updateUserRoles() {
        requireMethod('POST');
        requireAdmin();
        $b       = getRequestBody();
        $userId  = $b['userId'] ?? '';
        $roles   = (array)($b['roles'] ?? []);
        $isAdmin = in_array('ADMIN', $roles) ? 1 : 0;
        $db      = getDB();
        if (is_numeric($userId) && strlen($userId) !== 10) {
            $db->prepare("UPDATE users SET is_admin=:ia WHERE id=:id")->execute([':ia' => $isAdmin, ':id' => (int)$userId]);
        } else {
            $db->prepare("UPDATE users SET is_admin=:ia WHERE national_code=:nc")->execute([':ia' => $isAdmin, ':nc' => (string)$userId]);
        }
        jsonResponse(['status' => true, 'message' => 'نقش‌های کاربر به‌روز شد']);
    }

    // POST /Admin/ToggleRole — تغییر وضعیت فعال/غیرفعال نقش
    public function toggleRole() {
        requireMethod('POST');
        requireAdmin();

        $b      = getRequestBody();
        $id     = (int)($b['id']        ?? 0);
        $active = (int)($b['is_active'] ?? 0) ? 1 : 0;
        if (!$id) errorResponse('شناسه نقش الزامی است');

        $db   = getDB();
        $stmt = $db->prepare("SELECT id FROM system_roles WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) errorResponse('نقش یافت نشد', 404);

        $db->prepare("UPDATE system_roles SET is_active = :active WHERE id = :id")
           ->execute([':active' => $active, ':id' => $id]);

        jsonResponse(['status' => true, 'is_active' => $active]);
    }
}