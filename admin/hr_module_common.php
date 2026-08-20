<?php
if (!function_exists('hrEnsureCsrfToken')) {
    function hrEnsureCsrfToken() {
        if (empty($_SESSION['hr_csrf_token']) || !is_string($_SESSION['hr_csrf_token'])) {
            try {
                $_SESSION['hr_csrf_token'] = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                $_SESSION['hr_csrf_token'] = sha1(uniqid((string)mt_rand(), true));
            }
        }

        return $_SESSION['hr_csrf_token'];
    }
}

if (!function_exists('hrIsValidCsrfToken')) {
    function hrIsValidCsrfToken($token) {
        return is_string($token)
            && isset($_SESSION['hr_csrf_token'])
            && is_string($_SESSION['hr_csrf_token'])
            && hash_equals($_SESSION['hr_csrf_token'], $token);
    }
}

if (!function_exists('hrEnforcePostCsrf')) {
    function hrEnforcePostCsrf($redirect_file) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!hrIsValidCsrfToken($token)) {
            $_SESSION['error'] = 'Security check failed. Please refresh the page and try again.';
            header('Location: ' . $redirect_file);
            exit();
        }
    }
}

if (!function_exists('hrIsValidDate')) {
    function hrIsValidDate($date, $format = 'Y-m-d') {
        if (!is_string($date) || trim($date) === '') {
            return false;
        }

        $date_obj = DateTime::createFromFormat($format, $date);
        return $date_obj && $date_obj->format($format) === $date;
    }
}

if (!function_exists('hrSafeEnum')) {
    function hrSafeEnum($value, array $allowed, $default) {
        return in_array($value, $allowed, true) ? $value : $default;
    }
}

if (!function_exists('hrTableExists')) {
    function hrTableExists($conn, $table_name) {
        $sql = "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "s", $table_name);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $exists = $result && mysqli_num_rows($result) > 0;
        mysqli_stmt_close($stmt);

        return $exists;
    }
}

if (!function_exists('hrPartnerScopeContext')) {
    function hrPartnerScopeContext($conn) {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $cached = [
            'enabled' => false,
            'owner_user_id' => 0,
            'scoped_user_ids' => []
        ];

        $current_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
        if ($current_user_id <= 0 || !$conn || !function_exists('isApprovedFranchiseSellerAccount') || !function_exists('getFranchiseSellerScopeOwnerId')) {
            return $cached;
        }

        if (!isApprovedFranchiseSellerAccount($conn, $current_user_id)) {
            return $cached;
        }

        $owner_user_id = intval(getFranchiseSellerScopeOwnerId($conn, $current_user_id) ?? 0);
        if ($owner_user_id <= 0) {
            return $cached;
        }

        $scoped_user_ids = [$owner_user_id => true];
        if (hrTableExists($conn, 'partner_user_links')) {
            $links_stmt = mysqli_prepare($conn, "SELECT managed_user_id FROM partner_user_links WHERE owner_user_id = ?");
            if ($links_stmt) {
                mysqli_stmt_bind_param($links_stmt, "i", $owner_user_id);
                mysqli_stmt_execute($links_stmt);
                $links_result = mysqli_stmt_get_result($links_stmt);
                while ($links_result && ($link_row = mysqli_fetch_assoc($links_result))) {
                    $managed_user_id = intval($link_row['managed_user_id'] ?? 0);
                    if ($managed_user_id > 0) {
                        $scoped_user_ids[$managed_user_id] = true;
                    }
                }
                mysqli_stmt_close($links_stmt);
            }
        }

        $cached = [
            'enabled' => true,
            'owner_user_id' => $owner_user_id,
            'scoped_user_ids' => array_keys($scoped_user_ids)
        ];

        return $cached;
    }
}

if (!function_exists('hrIsPartnerScopeEnabled')) {
    function hrIsPartnerScopeEnabled($conn) {
        $ctx = hrPartnerScopeContext($conn);
        return !empty($ctx['enabled']);
    }
}

if (!function_exists('hrScopedUserIds')) {
    function hrScopedUserIds($conn) {
        $ctx = hrPartnerScopeContext($conn);
        return isset($ctx['scoped_user_ids']) && is_array($ctx['scoped_user_ids']) ? $ctx['scoped_user_ids'] : [];
    }
}

if (!function_exists('hrPartnerScopeOwnerUserId')) {
    function hrPartnerScopeOwnerUserId($conn) {
        $ctx = hrPartnerScopeContext($conn);
        return intval($ctx['owner_user_id'] ?? 0);
    }
}

if (!function_exists('hrScopeUserIdCsv')) {
    function hrScopeUserIdCsv($conn) {
        $ids = [];
        foreach (hrScopedUserIds($conn) as $id) {
            $id = intval($id);
            if ($id > 0) {
                $ids[$id] = true;
            }
        }
        if (empty($ids)) {
            return '';
        }
        return implode(',', array_keys($ids));
    }
}

if (!function_exists('hrEmployeeScopeSql')) {
    function hrEmployeeScopeSql($conn, $employee_alias = 'e', $user_column = 'user_id') {
        if (!hrIsPartnerScopeEnabled($conn)) {
            return '1=1';
        }
        $csv = hrScopeUserIdCsv($conn);
        if ($csv === '') {
            return '1=0';
        }
        return "{$employee_alias}.{$user_column} IS NOT NULL AND {$employee_alias}.{$user_column} IN ({$csv})";
    }
}

if (!function_exists('hrDepartmentScopeSql')) {
    function hrDepartmentScopeSql($conn, $department_alias = 'd', $employee_alias = 'e_scope') {
        if (!hrIsPartnerScopeEnabled($conn)) {
            return '1=1';
        }
        $csv = hrScopeUserIdCsv($conn);
        if ($csv === '') {
            return '1=0';
        }
        return "(
            {$department_alias}.manager_id IN ({$csv})
            OR EXISTS (
                SELECT 1
                FROM employees {$employee_alias}
                WHERE {$employee_alias}.department_id = {$department_alias}.id
                  AND {$employee_alias}.user_id IN ({$csv})
            )
        )";
    }
}

if (!function_exists('hrPositionScopeSql')) {
    function hrPositionScopeSql($conn, $position_alias = 'jp') {
        if (!hrIsPartnerScopeEnabled($conn)) {
            return '1=1';
        }
        $csv = hrScopeUserIdCsv($conn);
        if ($csv === '') {
            return '1=0';
        }
        return "{$position_alias}.created_by IN ({$csv})";
    }
}

if (!function_exists('hrEmployeeIdInScope')) {
    function hrEmployeeIdInScope($conn, $employee_id) {
        $employee_id = intval($employee_id);
        if ($employee_id <= 0) {
            return false;
        }
        if (!hrIsPartnerScopeEnabled($conn)) {
            return true;
        }

        $scope_sql = hrEmployeeScopeSql($conn, 'e', 'user_id');
        $query = "SELECT e.id FROM employees e WHERE e.id = ? AND {$scope_sql} LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $employee_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $ok = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('hrDepartmentIdInScope')) {
    function hrDepartmentIdInScope($conn, $department_id) {
        $department_id = intval($department_id);
        if ($department_id <= 0) {
            return false;
        }
        if (!hrIsPartnerScopeEnabled($conn)) {
            return true;
        }

        $scope_sql = hrDepartmentScopeSql($conn, 'd', 'e_scope');
        $query = "SELECT d.id FROM departments d WHERE d.id = ? AND {$scope_sql} LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $department_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $ok = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('hrPositionIdInScope')) {
    function hrPositionIdInScope($conn, $position_id) {
        $position_id = intval($position_id);
        if ($position_id <= 0) {
            return false;
        }
        if (!hrIsPartnerScopeEnabled($conn)) {
            return true;
        }
        $scope_sql = hrPositionScopeSql($conn, 'jp');
        $query = "SELECT jp.id FROM job_positions jp WHERE jp.id = ? AND {$scope_sql} LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $position_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $ok = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('hrRecordIdInEmployeeScope')) {
    function hrRecordIdInEmployeeScope($conn, $table_name, $record_id, $record_id_col = 'id', $employee_fk_col = 'employee_id') {
        $record_id = intval($record_id);
        if ($record_id <= 0) {
            return false;
        }
        if (!hrIsPartnerScopeEnabled($conn)) {
            return true;
        }
        $allowed_tables = [
            'attendance' => true,
            'schedules' => true,
            'leave_requests' => true,
            'leave_balance' => true,
            'performance_reviews' => true,
            'employee_turnover' => true,
            'payroll' => true,
            'employee_deductions' => true,
            'payslips' => true
        ];
        if (!isset($allowed_tables[$table_name])) {
            return false;
        }

        $scope_sql = hrEmployeeScopeSql($conn, 'e', 'user_id');
        $query = "SELECT t.`{$record_id_col}`
                  FROM `{$table_name}` t
                  INNER JOIN employees e ON e.id = t.`{$employee_fk_col}`
                  WHERE t.`{$record_id_col}` = ?
                    AND {$scope_sql}
                  LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $record_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $ok = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('hrCandidateIdInScope')) {
    function hrCandidateIdInScope($conn, $candidate_id) {
        $candidate_id = intval($candidate_id);
        if ($candidate_id <= 0) {
            return false;
        }
        if (!hrIsPartnerScopeEnabled($conn)) {
            return true;
        }
        $scope_sql = hrPositionScopeSql($conn, 'jp');
        $query = "SELECT c.id
                  FROM candidates c
                  INNER JOIN job_positions jp ON jp.id = c.position_id
                  WHERE c.id = ?
                    AND {$scope_sql}
                  LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $candidate_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $ok = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        return $ok;
    }
}
