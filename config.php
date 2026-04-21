<?php
/**
 * Xank Queue Management System - Configuration File
 *
 * This file contains configuration settings for the system
 * Edit these values to customize the system behavior
 */

// ==================== System Configuration ====================
define('SYSTEM_NAME', 'Xank');
define('SYSTEM_VERSION', '1.0.0');
define('TIMEZONE', 'UTC');

// ==================== Session Configuration ====================
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds
define('REMEMBER_ME_DURATION', 604800); // 7 days in seconds

// ==================== Detection System Configuration ====================
define('DETECTION_INTERVAL', 3000); // Milliseconds between detections
define('DETECTION_LOG_SIZE', 20); // Maximum number of logs to keep
define('AUTO_REFRESH_INTERVAL', 5000); // Dashboard auto-refresh in milliseconds

// ==================== Queue Configuration ====================
define('MAX_QUEUE_SIZE', 100); // Maximum customers in queue
define('PRIORITY_LEVELS', ['normal', 'high', 'urgent']);
define('SERVICE_TYPES', [
    'deposits' => 'Deposits',
    'withdrawals' => 'Withdrawals',
    'complaints' => 'Complaints',
    'enquiries' => 'Enquiries',
    'account-opening' => 'Account Opening',
    'loan-enquiry' => 'Loan Enquiry',
    'other' => 'Other'
]);

// ==================== Counter Configuration ====================
define('TOTAL_COUNTERS', 4);
define('COUNTER_STATUSES', ['serving', 'idle', 'busy', 'offline']);

// ==================== Notification Configuration ====================
define('NOTIFICATION_DURATION', 3000); // Milliseconds
define('ENABLE_SOUND_ALERTS', true);

// ==================== Database Configuration (Future Use) ====================
// define('DB_HOST', 'localhost');
// define('DB_USER', 'root');
// define('DB_PASSWORD', '');
// define('DB_NAME', 'xank');

// ==================== Email Configuration (Future Use) ====================
// define('SMTP_HOST', 'smtp.gmail.com');
// define('SMTP_PORT', 587);
// define('SMTP_USER', 'noreply@xank.com');
// define('SMTP_PASSWORD', '');

// ==================== User Roles ====================
define('USER_ROLES', [
    'counter_staff' => 'Counter Staff',
    'manager' => 'Branch Manager',
    'admin' => 'System Administrator'
]);

// ==================== Demo Users ====================
$demo_users = [
    [
        'email' => 'staff@xank.com',
        'password' => 'bank123',
        'name' => 'John Doe',
        'role' => 'Counter Staff'
    ],
    [
        'email' => 'manager@xank.com',
        'password' => 'manager123',
        'name' => 'Sarah Manager',
        'role' => 'Branch Manager'
    ],
    [
        'email' => 'admin@xank.com',
        'password' => 'admin123',
        'name' => 'Admin User',
        'role' => 'System Administrator'
    ]
];

// ==================== Utility Functions ====================

/**
 * Get current time formatted
 */
function getCurrentTimeFormatted() {
    return date('H:i:s');
}

/**
 * Get current date formatted
 */
function getCurrentDateFormatted() {
    return date('D, M d, Y');
}

/**
 * Check if user is logged in
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get user full name
 */
function getUserName() {
    return isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest';
}

/**
 * Get user role
 */
function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'Unknown';
}

/**
 * Sanitize user input
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Log activity (for future implementation)
 */
function logActivity($action, $details = '') {
    // TODO: Implement database logging
    // Example: INSERT INTO activity_logs (user_id, action, details, timestamp)
}

/**
 * Send notification (for future implementation)
 */
function sendNotification($user_id, $message, $type = 'info') {
    // TODO: Implement notification system
    // Example: Save to database or send email/SMS
}

/**
 * Format wait time
 */
function formatWaitTime($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;

    if ($hours > 0) {
        return "{$hours}h {$mins}m";
    }
    return "{$mins}m";
}

// ==================== Initialize Settings ====================
date_default_timezone_set(TIMEZONE);

?>
