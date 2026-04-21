<?php
require_once 'config.php';
require_once 'security.php';
require_once 'database_config.php';

set_security_headers();
start_secure_session();
touch_session_activity(SESSION_TIMEOUT);

// Check if user is logged in
require_login();

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Staff Member';
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'Counter Staff';
$user_id = $_SESSION['user_id'];

// Define role-based permissions
$role_permissions = [
    'Counter Staff' => [
        'dashboard' => true,
        'queue-management' => true,
        'analytics' => false,
        'staff-performance' => false,
        'sla-monitoring' => false,
        'customers' => false,
        'appointments' => false,
        'settings' => true,
        'help' => true,
        'can_add_customer' => true,
        'can_edit_customer' => false,
        'can_delete_customer' => false,
        'can_view_reports' => false,
        'can_view_staff_perf' => false,
        'is_staff' => true,
        'is_manager' => false,
        'is_admin' => false
    ],
    'Branch Manager' => [
        'dashboard' => true,
        'queue-management' => true,
        'analytics' => true,
        'staff-performance' => true,
        'sla-monitoring' => true,
        'customers' => true,
        'appointments' => true,
        'settings' => true,
        'help' => true,
        'can_add_customer' => true,
        'can_edit_customer' => true,
        'can_delete_customer' => true,
        'can_view_reports' => true,
        'can_view_staff_perf' => true,
        'is_staff' => false,
        'is_manager' => true,
        'is_admin' => false
    ],
    'System Administrator' => [
        'dashboard' => true,
        'queue-management' => true,
        'analytics' => true,
        'staff-performance' => true,
        'sla-monitoring' => true,
        'customers' => true,
        'appointments' => true,
        'settings' => true,
        'help' => true,
        'system-config' => true,
        'user-management' => true,
        'audit-logs' => true,
        'can_add_customer' => true,
        'can_edit_customer' => true,
        'can_delete_customer' => true,
        'can_view_reports' => true,
        'can_view_staff_perf' => true,
        'can_manage_users' => true,
        'can_view_audit' => true,
        'can_change_settings' => true,
        'is_staff' => false,
        'is_manager' => false,
        'is_admin' => true
    ]
];

$permissions = isset($role_permissions[$user_role]) ? $role_permissions[$user_role] : [];
$app_config = [
    'userRole' => $user_role,
    'userName' => $user_name,
    'apiUrl' => 'api.php',
    'csrfToken' => ensure_csrf_token(),
    'sessionTimeoutSeconds' => SESSION_TIMEOUT,
    'timezone' => TIMEZONE
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xank Advanced Queue Management System</title>
    <link rel="stylesheet" href="advanced-style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
</head>
<body>
    <div class="main-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Xank</h2>
                <p>Advanced QMS</p>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-section="dashboard">
                    <span class="icon">📊</span>
                    <span class="label">Dashboard</span>
                </a>

                <?php if(($permissions['queue-management'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="queue-management">
                    <span class="icon">👥</span>
                    <span class="label">Queue Management</span>
                </a>
                <?php endif; ?>

                <?php if(($permissions['analytics'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="analytics">
                    <span class="icon">📈</span>
                    <span class="label">Analytics & Reports</span>
                </a>
                <?php endif; ?>

                <?php if(($permissions['staff-performance'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="staff-performance">
                    <span class="icon">⭐</span>
                    <span class="label">Staff Performance</span>
                </a>
                <?php endif; ?>

                <?php if(($permissions['sla-monitoring'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="sla-monitoring">
                    <span class="icon">🎯</span>
                    <span class="label">SLA Monitoring</span>
                </a>
                <?php endif; ?>

                <?php if(($permissions['customers'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="customers">
                    <span class="icon">💼</span>
                    <span class="label">Customer Database</span>
                </a>
                <?php endif; ?>

                <?php if(($permissions['appointments'] ?? false)): ?>
                <a href="#" class="nav-item" data-section="appointments">
                    <span class="icon">📅</span>
                    <span class="label">Appointments</span>
                </a>
                <?php endif; ?>

                <a href="#" class="nav-item" data-section="settings">
                    <span class="icon">⚙️</span>
                    <span class="label">Settings</span>
                </a>

                <?php if(($permissions['is_admin'] ?? false)): ?>
                <div class="nav-divider"></div>
                <a href="#" class="nav-item" data-section="system-config">
                    <span class="icon">🔧</span>
                    <span class="label">System Configuration</span>
                </a>
                <a href="#" class="nav-item" data-section="user-management">
                    <span class="icon">👨‍💼</span>
                    <span class="label">User Management</span>
                </a>
                <a href="#" class="nav-item" data-section="audit-logs">
                    <span class="icon">📋</span>
                    <span class="label">Audit Logs</span>
                </a>
                <?php endif; ?>

                <a href="#" class="nav-item" data-section="help">
                    <span class="icon">❓</span>
                    <span class="label">Help & Support</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="avatar">👤</div>
                    <div class="user-details">
                        <p class="name"><?php echo htmlspecialchars($user_name); ?></p>
                        <p class="role"><?php echo htmlspecialchars($user_role); ?></p>
                    </div>
                </div>
                <a href="logout.php" class="btn-logout">🚪 Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar">☰</button>
                    <div class="breadcrumb">
                        <span id="current-section-title">Dashboard</span>
                    </div>
                </div>

                <div class="header-right">
                    <div class="search-bar">
                        <input type="text" id="global-search" placeholder="🔍 Search customers, staff...">
                    </div>

                    <div class="header-icons">
                        <button class="icon-btn notifications-btn" title="Notifications">
                            🔔
                            <span class="badge">3</span>
                        </button>
                        <button class="icon-btn" title="Export Data">📥</button>
                        <button class="icon-btn" title="Help">❓</button>
                    </div>
                </div>
            </header>

            <!-- Status Bar -->
            <div class="status-bar">
                <div class="status-item">
                    <span class="label">Current Time:</span>
                    <span id="current-time" class="value">--:--:--</span>
                </div>
                <div class="status-item">
                    <span class="label">System Status:</span>
                    <span class="value"><span class="status-dot active"></span> Online</span>
                </div>
                <div class="status-item">
                    <span class="label">Active Counters:</span>
                    <span class="value" id="active-counters">4/4</span>
                </div>
                <div class="status-item">
                    <span class="label">Today's Transactions:</span>
                    <span class="value" id="daily-transactions">142</span>
                </div>
            </div>

            <!-- Dynamic Content Sections -->
            <div class="content-wrapper">

                <!-- Dashboard Section -->
                <section id="dashboard" class="content-section active">
                    <div class="section-header">
                        <h1>Dashboard Overview</h1>
                        <div class="header-actions">
                            <button class="btn-refresh">🔄 Refresh</button>
                            <select class="time-filter">
                                <option>Today</option>
                                <option>This Week</option>
                                <option>This Month</option>
                            </select>
                        </div>
                    </div>

                    <!-- KPI Cards -->
                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <div class="kpi-header">
                                <h3>Total Customers</h3>
                                <span class="trend-up">↑ 12%</span>
                            </div>
                            <div class="kpi-value">287</div>
                            <div class="kpi-subtitle">Today</div>
                            <div class="mini-chart" id="chart-total-customers"></div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-header">
                                <h3>Average Wait Time</h3>
                                <span class="trend-down">↓ 8%</span>
                            </div>
                            <div class="kpi-value">4m 32s</div>
                            <div class="kpi-subtitle">Better than target</div>
                            <div class="progress-bar">
                                <div class="progress" style="width: 65%"></div>
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-header">
                                <h3>Customer Satisfaction</h3>
                                <span class="trend-up">↑ 5%</span>
                            </div>
                            <div class="kpi-value">4.6★</div>
                            <div class="kpi-subtitle">Out of 5.0</div>
                            <div class="rating-display">
                                <div class="stars">★★★★★</div>
                            </div>
                        </div>

                        <div class="kpi-card">
                            <div class="kpi-header">
                                <h3>SLA Compliance</h3>
                                <span class="trend-up">↑ 3%</span>
                            </div>
                            <div class="kpi-value">96.8%</div>
                            <div class="kpi-subtitle">Target: 95%</div>
                            <div class="progress-bar success">
                                <div class="progress" style="width: 96.8%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="charts-grid">
                        <div class="chart-container">
                            <h3>Customer Flow (Today)</h3>
                            <canvas id="chart-customer-flow"></canvas>
                        </div>

                        <div class="chart-container">
                            <h3>Service Type Distribution</h3>
                            <canvas id="chart-service-distribution"></canvas>
                        </div>
                    </div>

                    <!-- Queue Status -->
                    <div class="queue-status-section">
                        <h3>Real-Time Queue Status</h3>
                        <div class="counters-overview" id="counters-overview">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                </section>

                <!-- Queue Management Section -->
                <section id="queue-management" class="content-section">
                    <div class="section-header">
                        <h1>Queue Management</h1>
                        <div class="header-actions">
                            <button class="btn btn-primary" id="btn-add-customer">+ Add Customer</button>
                            <button class="btn btn-secondary">📥 Import</button>
                            <button class="btn btn-secondary">📤 Export</button>
                        </div>
                    </div>

                    <!-- Queue Controls -->
                    <div class="queue-controls">
                        <div class="control-group">
                            <input type="text" id="search-queue" placeholder="🔍 Search by name, ID, or phone...">
                        </div>
                        <div class="control-group">
                            <select id="filter-service">
                                <option value="">All Services</option>
                                <option value="deposits">Deposits</option>
                                <option value="withdrawals">Withdrawals</option>
                                <option value="complaints">Complaints</option>
                                <option value="enquiries">Enquiries</option>
                            </select>
                        </div>
                        <div class="control-group">
                            <select id="filter-priority">
                                <option value="">All Priorities</option>
                                <option value="normal">Normal</option>
                                <option value="high">High (Senior/PWD)</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <!-- Queue Table -->
                    <div class="table-container">
                        <table class="queue-table">
                            <thead>
                                <tr>
                                    <th>Position</th>
                                    <th>Customer Name</th>
                                    <th>ID / Account</th>
                                    <th>Service Type</th>
                                    <th>Priority</th>
                                    <th>Wait Time</th>
                                    <th>Counter</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="queue-table-body">
                                <!-- Data will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Analytics Section -->
                <section id="analytics" class="content-section">
                    <div class="section-header">
                        <h1>Analytics & Reports</h1>
                        <div class="header-actions">
                            <select class="date-range">
                                <option>Last 7 Days</option>
                                <option>Last 30 Days</option>
                                <option>Last Quarter</option>
                                <option>Custom Range</option>
                            </select>
                            <button class="btn btn-secondary">📥 Download Report</button>
                        </div>
                    </div>

                    <!-- Analytics Tabs -->
                    <div class="analytics-tabs">
                        <button class="tab-btn active" data-tab="volume">Volume Analysis</button>
                        <button class="tab-btn" data-tab="performance">Performance Metrics</button>
                        <button class="tab-btn" data-tab="trends">Trends & Patterns</button>
                    </div>

                    <!-- Volume Analysis -->
                    <div class="tab-content active" id="tab-volume">
                        <div class="analytics-grid">
                            <div class="chart-container large">
                                <h3>Daily Customer Volume</h3>
                                <canvas id="chart-daily-volume"></canvas>
                            </div>
                            <div class="chart-container large">
                                <h3>Peak Hours Analysis</h3>
                                <canvas id="chart-peak-hours"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics -->
                    <div class="tab-content" id="tab-performance">
                        <div class="metrics-cards">
                            <div class="metric-item">
                                <h4>Avg Service Duration</h4>
                                <p class="metric-value">7m 24s</p>
                                <p class="metric-change">↓ 12% vs last month</p>
                            </div>
                            <div class="metric-item">
                                <h4>Counter Utilization</h4>
                                <p class="metric-value">78%</p>
                                <p class="metric-change">↑ 5% vs last month</p>
                            </div>
                            <div class="metric-item">
                                <h4>First Contact Resolution</h4>
                                <p class="metric-value">89%</p>
                                <p class="metric-change">↑ 8% vs last month</p>
                            </div>
                            <div class="metric-item">
                                <h4>Staff Efficiency</h4>
                                <p class="metric-value">92%</p>
                                <p class="metric-change">↑ 3% vs last month</p>
                            </div>
                        </div>
                    </div>

                    <!-- Trends -->
                    <div class="tab-content" id="tab-trends">
                        <div class="chart-container">
                            <h3>30-Day Trends</h3>
                            <canvas id="chart-trends"></canvas>
                        </div>
                    </div>
                </section>

                <!-- Staff Performance Section -->
                <section id="staff-performance" class="content-section">
                    <div class="section-header">
                        <h1>Staff Performance Metrics</h1>
                        <div class="header-actions">
                            <select>
                                <option>Today</option>
                                <option>This Week</option>
                                <option>This Month</option>
                            </select>
                        </div>
                    </div>

                    <div class="performance-grid">
                        <div class="staff-card">
                            <div class="staff-header">
                                <h3>Jan Xandrei</h3>
                                <span class="badge-gold">⭐⭐⭐⭐⭐</span>
                            </div>
                            <div class="performance-stats">
                                <div class="stat-row">
                                    <span>Customers Served:</span>
                                    <strong>45</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Avg Service Time:</span>
                                    <strong>6m 15s</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Satisfaction Rating:</span>
                                    <strong>4.8/5.0</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Efficiency Score:</span>
                                    <strong>96%</strong>
                                </div>
                            </div>
                        </div>

                        <div class="staff-card">
                            <div class="staff-header">
                                <h3>JPGRN</h3>
                                <span class="badge-silver">⭐⭐⭐⭐</span>
                            </div>
                            <div class="performance-stats">
                                <div class="stat-row">
                                    <span>Customers Served:</span>
                                    <strong>38</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Avg Service Time:</span>
                                    <strong>7m 40s</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Satisfaction Rating:</span>
                                    <strong>4.5/5.0</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Efficiency Score:</span>
                                    <strong>88%</strong>
                                </div>
                            </div>
                        </div>

                        <div class="staff-card">
                            <div class="staff-header">
                                <h3>Xanverse</h3>
                                <span class="badge-bronze">⭐⭐⭐</span>
                            </div>
                            <div class="performance-stats">
                                <div class="stat-row">
                                    <span>Customers Served:</span>
                                    <strong>35</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Avg Service Time:</span>
                                    <strong>8m 20s</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Satisfaction Rating:</span>
                                    <strong>4.2/5.0</strong>
                                </div>
                                <div class="stat-row">
                                    <span>Efficiency Score:</span>
                                    <strong>82%</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SLA Monitoring Section -->
                <section id="sla-monitoring" class="content-section">
                    <div class="section-header">
                        <h1>SLA Monitoring & Compliance</h1>
                    </div>

                    <div class="sla-overview">
                        <div class="sla-metric">
                            <h4>Target Wait Time</h4>
                            <p>≤ 5 minutes</p>
                            <div class="sla-compliance-badge success">✓ 96.8% Compliant</div>
                        </div>
                        <div class="sla-metric">
                            <h4>Service Level</h4>
                            <p>80% within 10 min</p>
                            <div class="sla-compliance-badge success">✓ 97% Achieved</div>
                        </div>
                        <div class="sla-metric">
                            <h4>Peak Hour Target</h4>
                            <p>≤ 8 minutes</p>
                            <div class="sla-compliance-badge warning">⚠ 91% Compliant</div>
                        </div>
                        <div class="sla-metric">
                            <h4>Uptime SLA</h4>
                            <p>99.5% availability</p>
                            <div class="sla-compliance-badge success">✓ 99.9% Achieved</div>
                        </div>
                    </div>

                    <div class="chart-container">
                        <h3>SLA Compliance Trend</h3>
                        <canvas id="chart-sla-trend"></canvas>
                    </div>
                </section>

                <!-- Customers Section -->
                <section id="customers" class="content-section">
                    <div class="section-header">
                        <h1>Customer Database</h1>
                        <div class="header-actions">
                            <button class="btn btn-primary">+ New Customer</button>
                            <button class="btn btn-secondary">📥 Import CSV</button>
                            <button class="btn btn-secondary">📤 Export</button>
                        </div>
                    </div>

                    <div class="customer-filters">
                        <input type="text" placeholder="🔍 Search customers...">
                        <select>
                            <option>All Customers</option>
                            <option>VIP</option>
                            <option>Regular</option>
                            <option>Frequent Visitors</option>
                        </select>
                    </div>

                    <div class="table-container">
                        <table class="customer-table">
                            <thead>
                                <tr>
                                    <th>Customer ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Account Type</th>
                                    <th>VIP Status</th>
                                    <th>Last Visit</th>
                                    <th>Visits</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="customer-table-body">
                                <!-- Data will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Appointments Section -->
                <section id="appointments" class="content-section">
                    <div class="section-header">
                        <h1>Appointment Management</h1>
                        <div class="header-actions">
                            <button class="btn btn-primary" id="new-appointment-btn">+ New Appointment</button>
                        </div>
                    </div>

                    <div class="appointment-controls">
                        <input type="date" id="appointment-date" style="padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <select id="appointment-filter" style="padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px;">
                            <option value="">All Appointments</option>
                            <option value="today">Today</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="calendar-and-list">
                        <div class="appointments-list">
                            <h3>📅 Scheduled Appointments</h3>
                            <div id="appointments-list-container">
                                <!-- Appointments will be populated here -->
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Settings Section -->
                <section id="settings" class="content-section">
                    <div class="section-header">
                        <h1>System Settings</h1>
                    </div>

                    <div class="settings-tabs">
                        <button class="tab-btn active" data-tab="general">General</button>
                        <button class="tab-btn" data-tab="notifications">Notifications</button>
                        <button class="tab-btn" data-tab="security">Security</button>
                        <button class="tab-btn" data-tab="sla-config">SLA Configuration</button>
                    </div>

                    <div class="tab-content active" id="tab-general">
                        <div class="settings-form">
                            <div class="form-group">
                                <label>System Theme</label>
                                <select>
                                    <option>Light Mode</option>
                                    <option>Dark Mode</option>
                                    <option>Auto</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Language</label>
                                <select>
                                    <option>English</option>
                                    <option>Spanish</option>
                                    <option>French</option>
                                </select>
                            </div>
                            <button class="btn btn-primary">Save Changes</button>
                        </div>
                    </div>

                    <div class="tab-content" id="tab-notifications">
                        <div class="notification-settings">
                            <div class="setting-item">
                                <input type="checkbox" checked>
                                <label>Email Notifications</label>
                            </div>
                            <div class="setting-item">
                                <input type="checkbox" checked>
                                <label>SMS Alerts</label>
                            </div>
                            <div class="setting-item">
                                <input type="checkbox">
                                <label>Sound Alerts</label>
                            </div>
                            <button class="btn btn-primary">Save Preferences</button>
                        </div>
                    </div>
                </section>

                <!-- Admin Only: System Configuration -->
                <?php if(($permissions['is_admin'] ?? false)): ?>
                <section id="system-config" class="content-section">
                    <div class="section-header">
                        <h1>🔧 System Configuration</h1>
                    </div>

                    <div class="admin-card">
                        <h3>Database Settings</h3>
                        <div class="setting-item">
                            <label>Database Type:</label>
                            <p>SQLite (Local)</p>
                        </div>
                        <div class="setting-item">
                            <label>Database Size:</label>
                            <p>2.4 MB</p>
                        </div>
                        <button class="btn btn-secondary">Backup Database</button>
                        <button class="btn btn-danger">Reset Database</button>
                    </div>

                    <div class="admin-card">
                        <h3>System Settings</h3>
                        <div class="setting-item">
                            <label>System Version:</label>
                            <p>2.0 (Complete Edition)</p>
                        </div>
                        <div class="setting-item">
                            <label>Last Backup:</label>
                            <p>2024-04-17 14:30:45</p>
                        </div>
                        <button class="btn btn-primary">Check for Updates</button>
                    </div>

                    <div class="admin-card">
                        <h3>Performance Monitoring</h3>
                        <div class="setting-item">
                            <label>Active Sessions:</label>
                            <p>3</p>
                        </div>
                        <div class="setting-item">
                            <label>Daily Transactions:</label>
                            <p>287</p>
                        </div>
                        <div class="setting-item">
                            <label>System Uptime:</label>
                            <p>99.8%</p>
                        </div>
                    </div>
                </section>

                <!-- Admin Only: User Management -->
                <section id="user-management" class="content-section">
                    <div class="section-header">
                        <h1>👨‍💼 User Management</h1>
                        <div class="header-actions">
                            <button class="btn btn-primary">+ Add User</button>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="customer-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="user-table-body">
                                <tr>
                                    <td>U001</td>
                                    <td>John Doe</td>
                                    <td>staff@xank.com</td>
                                    <td><span class="role-badge">Counter Staff</span></td>
                                    <td>Operations</td>
                                    <td><span class="status-badge serving">Active</span></td>
                                    <td>2024-04-17 09:15</td>
                                    <td>
                                        <button class="action-btn" onclick="editUser('U001')">✏️</button>
                                        <button class="action-btn" onclick="resetPassword('U001')">🔑</button>
                                        <button class="action-btn" onclick="deactivateUser('U001')">🚫</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>U002</td>
                                    <td>Sarah Manager</td>
                                    <td>manager@xank.com</td>
                                    <td><span class="role-badge manager">Branch Manager</span></td>
                                    <td>Management</td>
                                    <td><span class="status-badge serving">Active</span></td>
                                    <td>2024-04-17 08:45</td>
                                    <td>
                                        <button class="action-btn" onclick="editUser('U002')">✏️</button>
                                        <button class="action-btn" onclick="resetPassword('U002')">🔑</button>
                                        <button class="action-btn" onclick="deactivateUser('U002')">🚫</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Admin Only: Audit Logs -->
                <section id="audit-logs" class="content-section">
                    <div class="section-header">
                        <h1>📋 Audit Logs</h1>
                        <div class="header-actions">
                            <button class="btn btn-secondary">📥 Export Logs</button>
                            <select style="padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <option>Last 24 Hours</option>
                                <option>Last 7 Days</option>
                                <option>Last 30 Days</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="customer-table">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="audit-table-body">
                                <tr>
                                    <td>2024-04-17 14:25:30</td>
                                    <td>John Doe</td>
                                    <td>CREATE</td>
                                    <td>Queue Entry</td>
                                    <td>Added customer CUST123</td>
                                    <td>192.168.1.100</td>
                                    <td><span class="status-badge serving">Success</span></td>
                                </tr>
                                <tr>
                                    <td>2024-04-17 14:20:15</td>
                                    <td>Sarah Manager</td>
                                    <td>UPDATE</td>
                                    <td>Customer</td>
                                    <td>Updated VIP status</td>
                                    <td>192.168.1.101</td>
                                    <td><span class="status-badge serving">Success</span></td>
                                </tr>
                                <tr>
                                    <td>2024-04-17 14:15:45</td>
                                    <td>Admin User</td>
                                    <td>DELETE</td>
                                    <td>Queue Entry</td>
                                    <td>Removed customer from queue</td>
                                    <td>192.168.1.102</td>
                                    <td><span class="status-badge serving">Success</span></td>
                                </tr>
                                <tr>
                                    <td>2024-04-17 14:10:20</td>
                                    <td>John Doe</td>
                                    <td>VIEW</td>
                                    <td>Analytics</td>
                                    <td>Accessed daily report</td>
                                    <td>192.168.1.100</td>
                                    <td><span class="status-badge serving">Success</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Help & Support Section -->
                <section id="help" class="content-section">
                    <div class="section-header">
                        <h1>Help & Support Center</h1>
                    </div>

                    <div class="help-grid">
                        <div class="help-card">
                            <h3>🎯 Getting Started</h3>
                            <p>Learn the basics of Xank Queue Management System</p>
                            <ul>
                                <li>Dashboard overview</li>
                                <li>How to add customers</li>
                                <li>Managing queues</li>
                                <li>Viewing real-time updates</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('getting-started')">Learn More</button>
                        </div>

                        <div class="help-card">
                            <h3>📊 Analytics Guide</h3>
                            <p>Understand system analytics and performance metrics</p>
                            <ul>
                                <li>Reading charts and graphs</li>
                                <li>Interpreting KPIs</li>
                                <li>Exporting reports</li>
                                <li>Historical analysis</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('analytics-guide')">Learn More</button>
                        </div>

                        <div class="help-card">
                            <h3>⭐ Staff Features</h3>
                            <p>Manage staff performance and efficiency metrics</p>
                            <ul>
                                <li>Performance tracking</li>
                                <li>Efficiency ratings</li>
                                <li>Customer satisfaction</li>
                                <li>Leaderboards</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('staff-features')">Learn More</button>
                        </div>

                        <div class="help-card">
                            <h3>🎯 SLA Compliance</h3>
                            <p>Monitor and maintain service level agreements</p>
                            <ul>
                                <li>SLA targets</li>
                                <li>Compliance tracking</li>
                                <li>Alert system</li>
                                <li>Reporting</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('sla-guide')">Learn More</button>
                        </div>

                        <div class="help-card">
                            <h3>👥 Customer Management</h3>
                            <p>Manage customer profiles and interactions</p>
                            <ul>
                                <li>Customer database</li>
                                <li>VIP management</li>
                                <li>Search and filter</li>
                                <li>Visit history</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('customer-guide')">Learn More</button>
                        </div>

                        <div class="help-card">
                            <h3>🔧 Troubleshooting</h3>
                            <p>Common issues and solutions</p>
                            <ul>
                                <li>Login problems</li>
                                <li>Data not loading</li>
                                <li>Charts not displaying</li>
                                <li>Performance issues</li>
                            </ul>
                            <button class="btn btn-secondary" onclick="openHelpModal('troubleshooting')">Learn More</button>
                        </div>
                    </div>

                    <div class="faq-section">
                        <h2>Frequently Asked Questions</h2>
                        <div class="faq-items">
                            <div class="faq-item">
                                <h4>How do I add a new customer to the queue?</h4>
                                <p>Go to Queue Management → Click "+ Add Customer" → Fill in customer details → Select service type and priority → Click "Add to Queue"</p>
                            </div>

                            <div class="faq-item">
                                <h4>How can I view customer analytics?</h4>
                                <p>Navigate to Analytics & Reports → Select desired time period → Choose between Volume Analysis, Performance Metrics, or Trends tabs</p>
                            </div>

                            <div class="faq-item">
                                <h4>How do I check staff performance?</h4>
                                <p>Click on Staff Performance Metrics in the sidebar. You'll see individual cards with customer satisfaction, efficiency scores, and service times.</p>
                            </div>

                            <div class="faq-item">
                                <h4>What does the SLA Monitoring section show?</h4>
                                <p>It displays real-time compliance with service level agreements, including wait time targets, service levels, and historical trends.</p>
                            </div>

                            <div class="faq-item">
                                <h4>How can I search for a customer?</h4>
                                <p>Use the global search in the top header bar, or go to Customer Database and use the filters to search by name, ID, or account type.</p>
                            </div>

                            <div class="faq-item">
                                <h4>Can I export data from the system?</h4>
                                <p>Yes! Most sections have export buttons. Go to Analytics & Reports and click "Download Report" or use export options in tables.</p>
                            </div>
                        </div>
                    </div>

                    <div class="contact-support">
                        <h3>Need Additional Help?</h3>
                        <p>Contact our support team</p>
                        <div class="contact-info">
                            <div class="contact-item">
                                <span class="icon">📧</span>
                                <span>support@xank.com</span>
                            </div>
                            <div class="contact-item">
                                <span class="icon">📞</span>
                                <span>+1-800-SECURE-BANK</span>
                            </div>
                            <div class="contact-item">
                                <span class="icon">💬</span>
                                <span>Live Chat Support Available</span>
                            </div>
                            <div class="contact-item">
                                <span class="icon">📍</span>
                                <span>Visit our help center online</span>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- Modal for Adding Customer -->
    <div id="customer-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Customer to Queue</h2>
                <button class="close-btn">&times;</button>
            </div>
            <form id="customer-form" class="form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Customer Name *</label>
                        <input type="text" id="form-customer-name" required>
                    </div>
                    <div class="form-group">
                        <label>Customer ID / Account *</label>
                        <input type="text" id="form-customer-id" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="form-customer-email">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" id="form-customer-phone">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Service Type *</label>
                        <select id="form-service-type" required>
                            <option value="">Select Service...</option>
                            <option value="deposits">Deposits</option>
                            <option value="withdrawals">Withdrawals</option>
                            <option value="complaints">Complaints</option>
                            <option value="enquiries">Enquiries</option>
                            <option value="account-opening">Account Opening</option>
                            <option value="loan">Loan Services</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Priority *</label>
                        <select id="form-priority" required>
                            <option value="normal">Normal</option>
                            <option value="high">High (Senior/PWD)</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea id="form-notes" rows="3"></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add to Queue</button>
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Notification Dropdown -->
    <div id="notifications-dropdown" class="notifications-dropdown">
        <div class="notifications-header">
            <h4>Notifications</h4>
            <button class="mark-all-read">Mark all as read</button>
        </div>
        <div class="notifications-list">
            <!-- Notifications will be populated here -->
        </div>
    </div>

    <script>
        window.APP_CONFIG = <?php echo json_encode($app_config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    <script src="advanced-script.js"></script>
</body>
</html>
