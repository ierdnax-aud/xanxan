<?php
/**
 * Xank Queue Management System - Enhanced Version
 * Advanced Database Configuration & Setup
 */

// Database Configuration
define('DB_TYPE', 'sqlite'); // or 'mysql' for production
define('DB_PATH', __DIR__ . '/database/xank.db');
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'xank');

// Initialize Database Connection
class DatabaseManager {
    private static $instance = null;
    private $connection = null;

    private function __construct() {
        if (DB_TYPE === 'sqlite') {
            $this->initSQLite();
        } else {
            $this->initMySQL();
        }
    }

    private function initSQLite() {
        try {
            // Create database directory if it doesn't exist
            if (!is_dir(__DIR__ . '/database')) {
                mkdir(__DIR__ . '/database', 0755, true);
            }

            $this->connection = new PDO('sqlite:' . DB_PATH);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->createTables();
            $this->seedIfEmpty();
            $this->ensureDefaultUsers();
        } catch (PDOException $e) {
            die('Database Connection Error: ' . $e->getMessage());
        }
    }

    private function initMySQL() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
                DB_USER,
                DB_PASSWORD
            );
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->createTables();
            $this->seedIfEmpty();
            $this->ensureDefaultUsers();
        } catch (PDOException $e) {
            die('Database Connection Error: ' . $e->getMessage());
        }
    }

    private function createTables() {
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                name TEXT NOT NULL,
                role TEXT NOT NULL,
                department TEXT,
                branch_id INTEGER,
                status TEXT DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                email TEXT,
                phone TEXT,
                account_type TEXT,
                priority TEXT DEFAULT 'normal',
                vip_status BOOLEAN DEFAULT 0,
                registration_date DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS queue_entries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                service_type TEXT NOT NULL,
                priority TEXT DEFAULT 'normal',
                counter_number INTEGER,
                entry_time DATETIME DEFAULT CURRENT_TIMESTAMP,
                start_service_time DATETIME,
                completion_time DATETIME,
                duration_seconds INTEGER,
                status TEXT DEFAULT 'waiting',
                staff_id INTEGER,
                satisfaction_rating INTEGER,
                notes TEXT,
                FOREIGN KEY(customer_id) REFERENCES customers(id),
                FOREIGN KEY(staff_id) REFERENCES users(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS counters (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                counter_number INTEGER NOT NULL UNIQUE,
                status TEXT DEFAULT 'idle',
                staff_id INTEGER,
                current_customer_id INTEGER,
                total_served INTEGER DEFAULT 0,
                avg_service_time INTEGER DEFAULT 0,
                branch_id INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(staff_id) REFERENCES users(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS branches (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                location TEXT NOT NULL,
                manager_id INTEGER,
                phone TEXT,
                email TEXT,
                total_counters INTEGER DEFAULT 4,
                operating_hours TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(manager_id) REFERENCES users(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS analytics (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                date DATE NOT NULL,
                branch_id INTEGER,
                total_customers INTEGER DEFAULT 0,
                peak_hour TEXT,
                avg_wait_time INTEGER,
                avg_service_time INTEGER,
                customer_satisfaction REAL,
                transactions_processed INTEGER,
                staff_efficiency REAL,
                recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(branch_id) REFERENCES branches(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                type TEXT NOT NULL,
                title TEXT NOT NULL,
                message TEXT NOT NULL,
                status TEXT DEFAULT 'unread',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(user_id) REFERENCES users(id)
            )
        ");

        $this->connection->exec(" 
            CREATE TABLE IF NOT EXISTS appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_name TEXT NOT NULL,
                service_type TEXT NOT NULL,
                appointment_date DATE NOT NULL,
                appointment_time TEXT NOT NULL,
                status TEXT DEFAULT 'pending',
                notes TEXT,
                created_by INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(created_by) REFERENCES users(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT NOT NULL,
                entity_type TEXT,
                entity_id INTEGER,
                details TEXT,
                ip_address TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(user_id) REFERENCES users(id)
            )
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS sla_metrics (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                counter_id INTEGER NOT NULL,
                date DATE NOT NULL,
                target_wait_time INTEGER,
                actual_wait_time INTEGER,
                compliance_percentage REAL,
                sla_breached BOOLEAN DEFAULT 0,
                FOREIGN KEY(counter_id) REFERENCES counters(id)
            )
        ");
    }

    private function seedIfEmpty() {
        $count = (int) $this->fetchOne("SELECT COUNT(*) AS c FROM users")['c'];
        if ($count > 0) {
            return;
        }

        $this->connection->beginTransaction();
        try {
            $users = [
                ['staff@xank.com', password_hash('bank123', PASSWORD_DEFAULT), 'John Doe', 'Counter Staff', 'Operations'],
                ['manager@xank.com', password_hash('manager123', PASSWORD_DEFAULT), 'Sarah Manager', 'Branch Manager', 'Management'],
                ['admin@xank.com', password_hash('admin123', PASSWORD_DEFAULT), 'Admin User', 'System Administrator', 'Technology']
            ];

            foreach ($users as $user) {
                $this->execute(
                    "INSERT INTO users (email, password, name, role, department, status) VALUES (?, ?, ?, ?, ?, 'active')",
                    $user
                );
            }

            $customers = [
                ['CUST001', 'John Michael Smith', 'john.smith@xmail.com', '+1-555-0101', 'Checking', 'normal', 0],
                ['CUST002', 'Sarah Jennifer Davis', 'sarah.davis@xmail.com', '+1-555-0102', 'Savings', 'normal', 1],
                ['CUST003', 'Robert Williams', 'robert.williams@xmail.com', '+1-555-0103', 'Premium', 'high', 1],
                ['CUST004', 'Emily Rachel Brown', 'emily.brown@xmail.com', '+1-555-0104', 'Student', 'normal', 0],
                ['CUST005', 'Michael Torres', 'michael.torres@xmail.com', '+1-555-0105', 'Business', 'urgent', 1]
            ];

            foreach ($customers as $customer) {
                $this->execute(
                    "INSERT INTO customers (customer_id, name, email, phone, account_type, priority, vip_status) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    $customer
                );
            }

            for ($i = 1; $i <= 4; $i++) {
                $this->execute(
                    "INSERT INTO counters (counter_number, status, total_served, avg_service_time) VALUES (?, 'idle', 0, 0)",
                    [$i]
                );
            }

            $this->execute(
                "UPDATE counters SET status = 'serving', staff_id = 1 WHERE counter_number = 1"
            );

            $queueSeed = [
                [1, 'deposits', 'normal', 1, 'serving', 1, 'Document verification in progress'],
                [2, 'withdrawals', 'normal', null, 'waiting', null, 'Token issued'],
                [3, 'complaints', 'high', null, 'waiting', null, 'Priority support required'],
                [4, 'enquiries', 'normal', null, 'waiting', null, 'Needs account clarification'],
                [5, 'deposits', 'urgent', null, 'waiting', null, 'High-priority business deposit']
            ];

            foreach ($queueSeed as $entry) {
                $this->execute(
                    "INSERT INTO queue_entries (customer_id, service_type, priority, counter_number, status, staff_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    $entry
                );
            }

            $appointments = [
                ['James Wilson', 'account-opening', date('Y-m-d'), '10:00', 'confirmed', 'Bring two valid IDs', 2],
                ['Lisa Anderson', 'loan', date('Y-m-d', strtotime('+1 day')), '11:30', 'pending', 'Loan pre-qualification meeting', 2],
                ['David Martinez', 'enquiries', date('Y-m-d', strtotime('+2 days')), '14:00', 'pending', 'Credit card discussion', 2]
            ];

            foreach ($appointments as $appt) {
                $this->execute(
                    "INSERT INTO appointments (customer_name, service_type, appointment_date, appointment_time, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    $appt
                );
            }

            $notifications = [
                [1, 'info', 'Queue Ready', 'You have active customers in queue.', 'unread'],
                [2, 'alert', 'SLA Watch', 'Waiting queue crossed threshold for complaints.', 'unread'],
                [3, 'success', 'System Ready', 'Xank dashboard initialized successfully.', 'unread']
            ];

            foreach ($notifications as $notification) {
                $this->execute(
                    "INSERT INTO notifications (user_id, type, title, message, status) VALUES (?, ?, ?, ?, ?)",
                    $notification
                );
            }

            $this->execute(
                "INSERT INTO audit_logs (user_id, action, entity_type, details, ip_address) VALUES (3, 'SYSTEM_INIT', 'database', 'Initial seed for Xank role-based environment', '127.0.0.1')"
            );

            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    private function ensureDefaultUsers() {
        $defaults = [
            ['staff@xank.com', 'bank123', 'John Doe', 'Counter Staff', 'Operations'],
            ['manager@xank.com', 'manager123', 'Sarah Manager', 'Branch Manager', 'Management'],
            ['admin@xank.com', 'admin123', 'Admin User', 'System Administrator', 'Technology']
        ];

        // Migrate old brand emails to Xank emails if present.
        $legacyMap = [
            'staff@securebank.com' => 'staff@xank.com',
            'manager@securebank.com' => 'manager@xank.com',
            'admin@securebank.com' => 'admin@xank.com'
        ];

        foreach ($legacyMap as $legacyEmail => $newEmail) {
            $legacy = $this->fetchOne('SELECT id FROM users WHERE email = ?', [$legacyEmail]);
            $existsNew = $this->fetchOne('SELECT id FROM users WHERE email = ?', [$newEmail]);
            if ($legacy && !$existsNew) {
                $this->execute('UPDATE users SET email = ? WHERE id = ?', [$newEmail, (int) $legacy['id']]);
            }
        }

        // Ensure baseline users exist and are active.
        foreach ($defaults as $user) {
            [$email, $password, $name, $role, $department] = $user;
            $row = $this->fetchOne('SELECT id, status FROM users WHERE email = ?', [$email]);

            if (!$row) {
                $this->execute(
                    "INSERT INTO users (email, password, name, role, department, status) VALUES (?, ?, ?, ?, ?, 'active')",
                    [$email, password_hash($password, PASSWORD_DEFAULT), $name, $role, $department]
                );
                continue;
            }

            if (($row['status'] ?? '') !== 'active') {
                $this->execute('UPDATE users SET status = ? WHERE id = ?', ['active', (int) $row['id']]);
            }
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception('Database Query Error: ' . $e->getMessage());
        }
    }

    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchOne($sql, $params = []) {
        return $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
    }

    public function execute($sql, $params = []) {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

// Initialize Database
$db = DatabaseManager::getInstance();

?>
