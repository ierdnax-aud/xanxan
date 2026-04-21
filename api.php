<?php
require_once 'config.php';
require_once 'security.php';
require_once 'database_config.php';

set_security_headers();
start_secure_session();
touch_session_activity(SESSION_TIMEOUT);
require_login();

header('Content-Type: application/json; charset=UTF-8');

date_default_timezone_set(TIMEZONE);

$rolePermissions = [
    'Counter Staff' => [
        'can_add_customer' => true,
        'can_edit_customer' => false,
        'can_delete_customer' => false,
        'can_manage_appointments' => false,
        'can_manage_users' => false,
        'can_view_analytics' => false,
        'can_view_audit' => false
    ],
    'Branch Manager' => [
        'can_add_customer' => true,
        'can_edit_customer' => true,
        'can_delete_customer' => true,
        'can_manage_appointments' => true,
        'can_manage_users' => false,
        'can_view_analytics' => true,
        'can_view_audit' => false
    ],
    'System Administrator' => [
        'can_add_customer' => true,
        'can_edit_customer' => true,
        'can_delete_customer' => true,
        'can_manage_appointments' => true,
        'can_manage_users' => true,
        'can_view_analytics' => true,
        'can_view_audit' => true
    ]
];

$currentRole = $_SESSION['user_role'] ?? 'Counter Staff';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$permissions = $rolePermissions[$currentRole] ?? $rolePermissions['Counter Staff'];

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = [];
}
$params = array_merge($_POST, $payload);

action_guard();

$action = $_GET['action'] ?? 'bootstrap';

try {
    switch ($action) {
        case 'bootstrap':
            respond([
                'user' => [
                    'id' => $currentUserId,
                    'name' => $_SESSION['user_name'] ?? 'Staff',
                    'role' => $currentRole,
                    'email' => $_SESSION['user_email'] ?? ''
                ],
                'permissions' => $permissions,
                'queue' => get_queue(),
                'customers' => get_customers(),
                'appointments' => get_appointments(),
                'notifications' => get_notifications(),
                'counters' => get_counters(),
                'kpis' => get_kpis(),
                'analytics' => get_analytics(),
                'users' => $permissions['can_manage_users'] ? get_users() : [],
                'auditLogs' => $permissions['can_view_audit'] ? get_audit_logs() : []
            ]);
            break;

        case 'queue_add':
            assert_permission('can_add_customer');
            queue_add($params);
            respond(['queue' => get_queue(), 'customers' => get_customers(), 'kpis' => get_kpis()]);
            break;

        case 'queue_complete':
            queue_complete((int) ($params['queue_id'] ?? 0));
            respond(['queue' => get_queue(), 'kpis' => get_kpis(), 'counters' => get_counters()]);
            break;

        case 'queue_delete':
            assert_permission('can_delete_customer');
            queue_delete((int) ($params['queue_id'] ?? 0));
            respond(['queue' => get_queue(), 'kpis' => get_kpis()]);
            break;

        case 'customer_update':
            assert_permission('can_edit_customer');
            customer_update($params);
            respond(['customers' => get_customers()]);
            break;

        case 'customer_delete':
            assert_permission('can_delete_customer');
            customer_delete((string) ($params['customer_id'] ?? ''));
            respond(['customers' => get_customers(), 'queue' => get_queue(), 'kpis' => get_kpis()]);
            break;

        case 'appointment_add':
            assert_permission('can_manage_appointments');
            appointment_add($params);
            respond(['appointments' => get_appointments()]);
            break;

        case 'appointment_status':
            assert_permission('can_manage_appointments');
            appointment_status((int) ($params['appointment_id'] ?? 0), (string) ($params['status'] ?? 'pending'));
            respond(['appointments' => get_appointments()]);
            break;

        case 'appointment_delete':
            assert_permission('can_manage_appointments');
            appointment_delete((int) ($params['appointment_id'] ?? 0));
            respond(['appointments' => get_appointments()]);
            break;

        case 'user_create':
            assert_permission('can_manage_users');
            user_create($params);
            respond(['users' => get_users()]);
            break;

        case 'user_toggle_status':
            assert_permission('can_manage_users');
            user_toggle_status((int) ($params['user_id'] ?? 0));
            respond(['users' => get_users()]);
            break;

        case 'user_reset_password':
            assert_permission('can_manage_users');
            user_reset_password((int) ($params['user_id'] ?? 0));
            respond(['users' => get_users()]);
            break;

        case 'user_update_role':
            assert_permission('can_manage_users');
            user_update_role((int) ($params['user_id'] ?? 0), (string) ($params['role'] ?? 'Counter Staff'));
            respond(['users' => get_users()]);
            break;

        case 'refresh_admin_data':
            assert_permission('can_manage_users');
            respond(['users' => get_users(), 'auditLogs' => get_audit_logs()]);
            break;

        default:
            error_response('Unknown action', 400);
    }
} catch (Throwable $e) {
    error_response($e->getMessage(), 400);
}

function action_guard() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        $incoming = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_valid_csrf_token($incoming)) {
            error_response('Invalid CSRF token', 403);
        }
    }
}

function assert_permission($perm) {
    global $permissions;
    if (empty($permissions[$perm])) {
        error_response('Permission denied', 403);
    }
}

function respond($data) {
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_SLASHES);
    exit;
}

function error_response($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

function audit($action, $entityType, $details) {
    global $db, $currentUserId;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $db->execute(
        "INSERT INTO audit_logs (user_id, action, entity_type, details, ip_address) VALUES (?, ?, ?, ?, ?)",
        [$currentUserId, $action, $entityType, $details, $ip]
    );
}

function get_queue() {
    global $db;
    return $db->fetchAll(
        "SELECT q.id, c.customer_id AS customerId, c.name AS customerName, c.email, c.phone,
                q.service_type AS service, q.priority, q.status, q.counter_number AS counter,
                q.entry_time AS entryTime,
                CAST((julianday('now') - julianday(q.entry_time)) * 24 * 60 AS INTEGER) AS waitMinutes,
                COALESCE(u.name, '') AS staffName
         FROM queue_entries q
         JOIN customers c ON c.id = q.customer_id
         LEFT JOIN users u ON u.id = q.staff_id
         WHERE q.status IN ('waiting', 'serving')
         ORDER BY CASE q.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 ELSE 3 END, q.entry_time ASC"
    );
}

function get_customers() {
    global $db;
    return $db->fetchAll(
        "SELECT customer_id AS customerId, name, email, phone, account_type AS accountType,
                priority, vip_status AS vip, registration_date AS registeredAt
         FROM customers
         ORDER BY registration_date DESC"
    );
}

function get_appointments() {
    global $db;
    return $db->fetchAll(
        "SELECT id, customer_name AS customerName, service_type AS service,
                appointment_date AS date, appointment_time AS time, status, notes
         FROM appointments
         ORDER BY appointment_date ASC, appointment_time ASC"
    );
}

function get_notifications() {
    global $db, $currentUserId;
    return $db->fetchAll(
        "SELECT id, type, title, message,
                CASE WHEN status = 'read' THEN 1 ELSE 0 END AS isRead,
                created_at AS createdAt
         FROM notifications
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT 12",
        [$currentUserId]
    );
}

function get_counters() {
    global $db;
    return $db->fetchAll(
    "SELECT counter_number AS counterNumber, c.status AS status,
                COALESCE(u.name, '') AS staffName,
                total_served AS totalServed,
                avg_service_time AS avgServiceTime
         FROM counters c
         LEFT JOIN users u ON u.id = c.staff_id
         ORDER BY counter_number ASC"
    );
}

function get_kpis() {
    global $db;
    $today = date('Y-m-d');

    $total = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM queue_entries WHERE DATE(entry_time) = ?", [$today])['c'] ?? 0);
    $waiting = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM queue_entries WHERE status = 'waiting'")['c'] ?? 0);
    $served = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM queue_entries WHERE status = 'completed' AND DATE(completion_time) = ?", [$today])['c'] ?? 0);
    $avgWait = (int) ($db->fetchOne(
        "SELECT AVG((julianday('now') - julianday(entry_time)) * 24 * 60) AS avgWait
         FROM queue_entries
         WHERE status = 'waiting'"
    )['avgWait'] ?? 0);

    $activeCounters = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM counters WHERE status != 'offline'")['c'] ?? 0);
    $totalCounters = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM counters")['c'] ?? 0);

    return [
        'totalCustomersToday' => $total,
        'waitingCustomers' => $waiting,
        'servedToday' => $served,
        'avgWaitMinutes' => max(0, $avgWait),
        'activeCounters' => $activeCounters,
        'totalCounters' => $totalCounters,
        'dailyTransactions' => $total
    ];
}

function get_analytics() {
    global $db;

    $serviceRows = $db->fetchAll(
        "SELECT service_type AS service, COUNT(*) AS total
         FROM queue_entries
         GROUP BY service_type
         ORDER BY total DESC"
    );

    $volumeRows = $db->fetchAll(
        "SELECT DATE(entry_time) AS day, COUNT(*) AS total
         FROM queue_entries
         WHERE DATE(entry_time) >= DATE('now', '-6 days')
         GROUP BY DATE(entry_time)
         ORDER BY day ASC"
    );

    return [
        'serviceDistribution' => $serviceRows,
        'dailyVolume' => $volumeRows
    ];
}

function get_users() {
    global $db;
    return $db->fetchAll(
        "SELECT id, name, email, role, COALESCE(department, 'General') AS department,
                status, COALESCE(last_login, '') AS lastLogin, created_at AS createdAt
         FROM users
         ORDER BY created_at DESC"
    );
}

function get_audit_logs() {
    global $db;
    return $db->fetchAll(
        "SELECT a.id, a.created_at AS timestamp, COALESCE(u.name, 'System') AS userName,
                a.action, a.entity_type AS entityType, a.details, a.ip_address AS ipAddress
         FROM audit_logs a
         LEFT JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC
         LIMIT 60"
    );
}

function queue_add($params) {
    global $db;

    $name = trim((string) ($params['customer_name'] ?? ''));
    $customerCode = strtoupper(trim((string) ($params['customer_id'] ?? '')));
    $email = trim((string) ($params['email'] ?? ''));
    $phone = trim((string) ($params['phone'] ?? ''));
    $service = trim((string) ($params['service_type'] ?? ''));
    $priority = trim((string) ($params['priority'] ?? 'normal'));
    $notes = trim((string) ($params['notes'] ?? ''));

    if ($name === '' || $customerCode === '' || $service === '') {
        throw new Exception('Name, customer ID, and service are required.');
    }

    $existing = $db->fetchOne("SELECT id FROM customers WHERE customer_id = ?", [$customerCode]);
    if ($existing) {
        $customerPk = (int) $existing['id'];
        $db->execute(
            "UPDATE customers SET name = ?, email = ?, phone = ?, priority = ? WHERE id = ?",
            [$name, $email, $phone, $priority, $customerPk]
        );
    } else {
        $db->execute(
            "INSERT INTO customers (customer_id, name, email, phone, account_type, priority, vip_status) VALUES (?, ?, ?, ?, 'General', ?, 0)",
            [$customerCode, $name, $email, $phone, $priority]
        );
        $customerPk = (int) $db->lastInsertId();
    }

    $db->execute(
        "INSERT INTO queue_entries (customer_id, service_type, priority, status, notes) VALUES (?, ?, ?, 'waiting', ?)",
        [$customerPk, $service, $priority, $notes]
    );

    audit('QUEUE_ADD', 'queue_entries', 'Added customer ' . $customerCode . ' to queue');
}

function queue_complete($queueId) {
    global $db, $currentUserId;
    if ($queueId <= 0) {
        throw new Exception('Invalid queue ID.');
    }

    $entry = $db->fetchOne("SELECT id, entry_time, customer_id, counter_number FROM queue_entries WHERE id = ?", [$queueId]);
    if (!$entry) {
        throw new Exception('Queue entry not found.');
    }

    $db->execute(
        "UPDATE queue_entries
         SET status = 'completed', completion_time = CURRENT_TIMESTAMP,
             duration_seconds = CAST((julianday('now') - julianday(entry_time)) * 86400 AS INTEGER),
             staff_id = ?
         WHERE id = ?",
        [$currentUserId, $queueId]
    );

    if (!empty($entry['counter_number'])) {
        $db->execute(
            "UPDATE counters SET status = 'idle', current_customer_id = NULL, total_served = total_served + 1 WHERE counter_number = ?",
            [(int) $entry['counter_number']]
        );
    }

    audit('QUEUE_COMPLETE', 'queue_entries', 'Completed queue entry #' . $queueId);
}

function queue_delete($queueId) {
    global $db;
    if ($queueId <= 0) {
        throw new Exception('Invalid queue ID.');
    }

    $db->execute("DELETE FROM queue_entries WHERE id = ?", [$queueId]);
    audit('QUEUE_DELETE', 'queue_entries', 'Deleted queue entry #' . $queueId);
}

function customer_update($params) {
    global $db;

    $customerId = trim((string) ($params['customer_id'] ?? ''));
    if ($customerId === '') {
        throw new Exception('Customer ID is required.');
    }

    $phone = trim((string) ($params['phone'] ?? ''));
    $email = trim((string) ($params['email'] ?? ''));
    $accountType = trim((string) ($params['account_type'] ?? 'General'));

    $db->execute(
        "UPDATE customers SET phone = ?, email = ?, account_type = ? WHERE customer_id = ?",
        [$phone, $email, $accountType, $customerId]
    );

    audit('CUSTOMER_UPDATE', 'customers', 'Updated customer ' . $customerId);
}

function customer_delete($customerId) {
    global $db;
    if ($customerId === '') {
        throw new Exception('Customer ID is required.');
    }

    $row = $db->fetchOne("SELECT id FROM customers WHERE customer_id = ?", [$customerId]);
    if (!$row) {
        throw new Exception('Customer not found.');
    }

    $customerPk = (int) $row['id'];
    $db->execute("DELETE FROM queue_entries WHERE customer_id = ?", [$customerPk]);
    $db->execute("DELETE FROM customers WHERE id = ?", [$customerPk]);

    audit('CUSTOMER_DELETE', 'customers', 'Deleted customer ' . $customerId);
}

function appointment_add($params) {
    global $db, $currentUserId;

    $name = trim((string) ($params['customer_name'] ?? ''));
    $service = trim((string) ($params['service_type'] ?? ''));
    $date = trim((string) ($params['date'] ?? ''));
    $time = trim((string) ($params['time'] ?? ''));
    $notes = trim((string) ($params['notes'] ?? ''));

    if ($name === '' || $service === '' || $date === '' || $time === '') {
        throw new Exception('All appointment fields are required.');
    }

    $db->execute(
        "INSERT INTO appointments (customer_name, service_type, appointment_date, appointment_time, status, notes, created_by)
         VALUES (?, ?, ?, ?, 'pending', ?, ?)",
        [$name, $service, $date, $time, $notes, $currentUserId]
    );

    audit('APPOINTMENT_ADD', 'appointments', 'Created appointment for ' . $name);
}

function appointment_status($appointmentId, $status) {
    global $db;
    $allowed = ['pending', 'confirmed', 'completed', 'cancelled'];

    if ($appointmentId <= 0 || !in_array($status, $allowed, true)) {
        throw new Exception('Invalid appointment update.');
    }

    $db->execute("UPDATE appointments SET status = ? WHERE id = ?", [$status, $appointmentId]);
    audit('APPOINTMENT_STATUS', 'appointments', 'Set appointment #' . $appointmentId . ' to ' . $status);
}

function appointment_delete($appointmentId) {
    global $db;
    if ($appointmentId <= 0) {
        throw new Exception('Invalid appointment ID.');
    }

    $db->execute("DELETE FROM appointments WHERE id = ?", [$appointmentId]);
    audit('APPOINTMENT_DELETE', 'appointments', 'Deleted appointment #' . $appointmentId);
}

function user_create($params) {
    global $db;

    $name = trim((string) ($params['name'] ?? ''));
    $email = strtolower(trim((string) ($params['email'] ?? '')));
    $role = trim((string) ($params['role'] ?? 'Counter Staff'));
    $department = trim((string) ($params['department'] ?? 'General'));
    $password = (string) ($params['password'] ?? 'welcome123');

    if ($name === '' || $email === '') {
        throw new Exception('Name and email are required.');
    }

    $validRoles = ['Counter Staff', 'Branch Manager', 'System Administrator'];
    if (!in_array($role, $validRoles, true)) {
        throw new Exception('Invalid role selected.');
    }

    $db->execute(
        "INSERT INTO users (email, password, name, role, department, status) VALUES (?, ?, ?, ?, ?, 'active')",
        [$email, password_hash($password, PASSWORD_DEFAULT), $name, $role, $department]
    );

    audit('USER_CREATE', 'users', 'Created user ' . $email . ' with role ' . $role);
}

function user_toggle_status($userId) {
    global $db;
    if ($userId <= 0) {
        throw new Exception('Invalid user ID.');
    }

    $row = $db->fetchOne("SELECT status, email FROM users WHERE id = ?", [$userId]);
    if (!$row) {
        throw new Exception('User not found.');
    }

    $newStatus = ($row['status'] === 'active') ? 'inactive' : 'active';
    $db->execute("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $userId]);
    audit('USER_STATUS', 'users', 'Set user ' . $row['email'] . ' to ' . $newStatus);
}

function user_reset_password($userId) {
    global $db;
    if ($userId <= 0) {
        throw new Exception('Invalid user ID.');
    }

    $row = $db->fetchOne("SELECT email FROM users WHERE id = ?", [$userId]);
    if (!$row) {
        throw new Exception('User not found.');
    }

    $db->execute(
        "UPDATE users SET password = ? WHERE id = ?",
        [password_hash('welcome123', PASSWORD_DEFAULT), $userId]
    );

    audit('USER_RESET_PASSWORD', 'users', 'Reset password for ' . $row['email']);
}

function user_update_role($userId, $role) {
    global $db;
    $validRoles = ['Counter Staff', 'Branch Manager', 'System Administrator'];

    if ($userId <= 0 || !in_array($role, $validRoles, true)) {
        throw new Exception('Invalid user role update.');
    }

    $row = $db->fetchOne("SELECT email FROM users WHERE id = ?", [$userId]);
    if (!$row) {
        throw new Exception('User not found.');
    }

    $db->execute("UPDATE users SET role = ? WHERE id = ?", [$role, $userId]);
    audit('USER_ROLE_UPDATE', 'users', 'Changed role for ' . $row['email'] . ' to ' . $role);
}
