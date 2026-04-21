const appConfig = window.APP_CONFIG || {};

const roles = {
    'Counter Staff': {
        sections: ['dashboard', 'queue-management', 'settings', 'help']
    },
    'Branch Manager': {
        sections: ['dashboard', 'queue-management', 'analytics', 'staff-performance', 'sla-monitoring', 'customers', 'appointments', 'settings', 'help']
    },
    'System Administrator': {
        sections: ['dashboard', 'queue-management', 'analytics', 'staff-performance', 'sla-monitoring', 'customers', 'appointments', 'settings', 'help', 'system-config', 'user-management', 'audit-logs']
    }
};

const state = {
    currentSection: 'dashboard',
    user: null,
    permissions: {},
    queue: [],
    customers: [],
    appointments: [],
    notifications: [],
    counters: [],
    kpis: {},
    analytics: { serviceDistribution: [], dailyVolume: [] },
    users: [],
    auditLogs: [],
    charts: {}
};

const storageKeys = {
    section: 'xank.activeSection'
};

document.addEventListener('DOMContentLoaded', async () => {
    bindGlobalEvents();
    updateTime();
    setInterval(updateTime, 1000);

    await refreshAllData();

    const desiredSection = localStorage.getItem(storageKeys.section) || 'dashboard';
    switchSection(desiredSection);
});

function bindGlobalEvents() {
    document.querySelectorAll('.nav-item').forEach((item) => {
        item.addEventListener('click', (event) => {
            event.preventDefault();
            switchSection(item.dataset.section || 'dashboard');
        });
    });

    document.querySelectorAll('.btn-refresh').forEach((btn) => {
        btn.addEventListener('click', async () => {
            await refreshAllData();
            showNotification('Data refreshed successfully.', 'success');
        });
    });

    document.getElementById('customer-form')?.addEventListener('submit', handleAddCustomer);
    document.getElementById('btn-add-customer')?.addEventListener('click', () => openModal('customer-modal'));
    document.getElementById('search-queue')?.addEventListener('input', renderQueueTable);
    document.getElementById('filter-service')?.addEventListener('change', renderQueueTable);
    document.getElementById('filter-priority')?.addEventListener('change', renderQueueTable);
    document.getElementById('global-search')?.addEventListener('input', handleGlobalSearch);

    document.getElementById('new-appointment-btn')?.addEventListener('click', createAppointmentFlow);
    document.getElementById('appointment-filter')?.addEventListener('change', renderAppointmentsList);
    document.getElementById('appointment-date')?.addEventListener('change', renderAppointmentsList);

    document.querySelector('.icon-btn[title="Export Data"]')?.addEventListener('click', exportSnapshot);
    document.querySelector('.btn.btn-secondary')?.addEventListener('click', exportSnapshot);

    document.querySelectorAll('.close-modal, .close-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.modal.active').forEach((modal) => modal.classList.remove('active'));
        });
    });

    document.querySelector('.notifications-btn')?.addEventListener('click', toggleNotificationsPanel);

    document.addEventListener('click', (event) => {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach((modal) => modal.classList.remove('active'));
            document.getElementById('notifications-dropdown')?.classList.remove('active');
            removeSearchDropdown();
        }

        if ((event.ctrlKey || event.metaKey) && event.key === '/') {
            event.preventDefault();
            document.getElementById('global-search')?.focus();
        }
    });
}

async function apiRequest(action, method = 'GET', body = null) {
    const headers = { Accept: 'application/json' };
    const options = { method, headers };

    if (method !== 'GET') {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = appConfig.csrfToken || '';
        options.body = JSON.stringify(body || {});
    }

    const response = await fetch(`${appConfig.apiUrl || 'api.php'}?action=${encodeURIComponent(action)}`, options);
    const payload = await response.json();

    if (!payload.ok) {
        throw new Error(payload.error || 'Request failed');
    }

    return payload.data;
}

async function refreshAllData() {
    try {
        const data = await apiRequest('bootstrap');

        state.user = data.user;
        state.permissions = data.permissions || {};
        state.queue = data.queue || [];
        state.customers = data.customers || [];
        state.appointments = data.appointments || [];
        state.notifications = data.notifications || [];
        state.counters = data.counters || [];
        state.kpis = data.kpis || {};
        state.analytics = data.analytics || { serviceDistribution: [], dailyVolume: [] };
        state.users = data.users || [];
        state.auditLogs = data.auditLogs || [];

        hideRestrictedSections();
        renderAll();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

function hideRestrictedSections() {
    const role = appConfig.userRole || 'Counter Staff';
    const allowedSections = roles[role]?.sections || roles['Counter Staff'].sections;

    document.querySelectorAll('.content-section').forEach((section) => {
        section.style.display = allowedSections.includes(section.id) ? '' : 'none';
    });
}

function renderAll() {
    updateKPIs();
    updateCountersOverview();
    renderQueueTable();
    renderCustomersTable();
    renderAppointmentsList();
    renderNotificationsBadge();
    renderUserTable();
    renderAuditTable();
    renderAnalyticsCharts();
}

function switchSection(section) {
    const role = appConfig.userRole || 'Counter Staff';
    const allowedSections = roles[role]?.sections || [];

    if (!allowedSections.includes(section)) {
        showNotification('You do not have permission to access this section.', 'error');
        return;
    }

    state.currentSection = section;
    localStorage.setItem(storageKeys.section, section);

    document.querySelectorAll('.nav-item').forEach((item) => {
        item.classList.toggle('active', item.dataset.section === section);
    });

    document.querySelectorAll('.content-section').forEach((node) => {
        node.classList.toggle('active', node.id === section);
    });

    const titleMap = {
        dashboard: 'Dashboard Overview',
        'queue-management': 'Queue Management',
        analytics: 'Analytics and Reports',
        'staff-performance': 'Staff Performance',
        'sla-monitoring': 'SLA Monitoring',
        customers: 'Customer Database',
        appointments: 'Appointment Management',
        settings: 'System Settings',
        'system-config': 'System Configuration',
        'user-management': 'User Management',
        'audit-logs': 'Audit Logs',
        help: 'Help and Support'
    };

    const titleNode = document.getElementById('current-section-title');
    if (titleNode) {
        titleNode.textContent = titleMap[section] || 'Dashboard';
    }
}

function updateKPIs() {
    const kpiValues = document.querySelectorAll('.kpi-value');
    if (kpiValues.length >= 4) {
        kpiValues[0].textContent = state.kpis.totalCustomersToday ?? 0;
        kpiValues[1].textContent = `${state.kpis.avgWaitMinutes ?? 0}m`;
        kpiValues[2].textContent = `${calculateSatisfaction().toFixed(1)}★`;
        kpiValues[3].textContent = `${calculateSLA().toFixed(1)}%`;
    }

    const activeCounters = document.getElementById('active-counters');
    const dailyTransactions = document.getElementById('daily-transactions');

    if (activeCounters) {
        activeCounters.textContent = `${state.kpis.activeCounters ?? 0}/${state.kpis.totalCounters ?? 0}`;
    }

    if (dailyTransactions) {
        dailyTransactions.textContent = `${state.kpis.dailyTransactions ?? 0}`;
    }
}

function calculateSatisfaction() {
    const served = Number(state.kpis.servedToday || 0);
    const waiting = Number(state.kpis.waitingCustomers || 0);
    if (served + waiting === 0) return 4.5;
    return Math.max(3.8, Math.min(5.0, 5 - waiting / (served + waiting + 1)));
}

function calculateSLA() {
    const wait = Number(state.kpis.avgWaitMinutes || 0);
    return Math.max(70, Math.min(99.9, 100 - wait * 2));
}

function updateCountersOverview() {
    const container = document.getElementById('counters-overview');
    if (!container) return;

    container.innerHTML = state.counters.map((counter) => `
        <div class="counter-widget ${escapeHtml(counter.status || 'idle')}">
            <div class="counter-num">Counter ${escapeHtml(String(counter.counterNumber || '-'))}</div>
            <div class="counter-status">${escapeHtml((counter.status || 'idle').toUpperCase())}</div>
            <div class="counter-serving">${escapeHtml(counter.staffName || 'Unassigned')}</div>
        </div>
    `).join('');
}

function queueFilters() {
    const searchTerm = (document.getElementById('search-queue')?.value || '').toLowerCase().trim();
    const service = document.getElementById('filter-service')?.value || '';
    const priority = document.getElementById('filter-priority')?.value || '';
    return { searchTerm, service, priority };
}

function renderQueueTable() {
    const tbody = document.getElementById('queue-table-body');
    if (!tbody) return;

    const { searchTerm, service, priority } = queueFilters();
    const filtered = state.queue.filter((item) => {
        const name = String(item.customerName || '').toLowerCase();
        const id = String(item.customerId || '').toLowerCase();
        const serviceMatch = !service || item.service === service;
        const priorityMatch = !priority || item.priority === priority;
        return (name.includes(searchTerm) || id.includes(searchTerm)) && serviceMatch && priorityMatch;
    });

    tbody.innerHTML = filtered.map((item, index) => {
        const canDelete = !!state.permissions.can_delete_customer;

        return `
            <tr>
                <td><strong>${index + 1}</strong></td>
                <td>${escapeHtml(item.customerName || '')}</td>
                <td>${escapeHtml(item.customerId || '')}</td>
                <td>${escapeHtml(capitalize(item.service || ''))}</td>
                <td><span class="priority-${escapeHtml(item.priority || 'normal')}">${escapeHtml((item.priority || 'normal').toUpperCase())}</span></td>
                <td>${escapeHtml(formatWait(item.waitMinutes))}</td>
                <td>${item.counter ? `Counter ${escapeHtml(String(item.counter))}` : '-'}</td>
                <td><span class="status-badge ${escapeHtml(item.status || 'waiting')}">${escapeHtml((item.status || 'waiting').toUpperCase())}</span></td>
                <td>
                    <button class="action-btn" onclick="completeQueueEntry(${Number(item.id)})" title="Complete">Complete</button>
                    ${canDelete ? `<button class="action-btn" onclick="deleteQueueEntry(${Number(item.id)})" title="Delete">Delete</button>` : ''}
                </td>
            </tr>
        `;
    }).join('');
}

async function handleAddCustomer(event) {
    event.preventDefault();

    const payload = {
        customer_name: document.getElementById('form-customer-name')?.value || '',
        customer_id: document.getElementById('form-customer-id')?.value || '',
        email: document.getElementById('form-customer-email')?.value || '',
        phone: document.getElementById('form-customer-phone')?.value || '',
        service_type: document.getElementById('form-service-type')?.value || '',
        priority: document.getElementById('form-priority')?.value || 'normal',
        notes: document.getElementById('form-notes')?.value || ''
    };

    try {
        const data = await apiRequest('queue_add', 'POST', payload);
        state.queue = data.queue || state.queue;
        state.customers = data.customers || state.customers;
        state.kpis = data.kpis || state.kpis;

        renderQueueTable();
        renderCustomersTable();
        updateKPIs();

        document.getElementById('customer-form')?.reset();
        document.getElementById('customer-modal')?.classList.remove('active');
        showNotification('Customer added to queue.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function completeQueueEntry(queueId) {
    try {
        const data = await apiRequest('queue_complete', 'POST', { queue_id: queueId });
        state.queue = data.queue || [];
        state.kpis = data.kpis || state.kpis;
        state.counters = data.counters || state.counters;

        renderQueueTable();
        updateKPIs();
        updateCountersOverview();
        showNotification('Queue item completed.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function deleteQueueEntry(queueId) {
    if (!confirm('Remove this queue entry?')) return;

    try {
        const data = await apiRequest('queue_delete', 'POST', { queue_id: queueId });
        state.queue = data.queue || [];
        state.kpis = data.kpis || state.kpis;
        renderQueueTable();
        updateKPIs();
        showNotification('Queue item deleted.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

function renderCustomersTable() {
    const tbody = document.getElementById('customer-table-body');
    if (!tbody) return;

    const canEdit = !!state.permissions.can_edit_customer;
    const canDelete = !!state.permissions.can_delete_customer;

    tbody.innerHTML = state.customers.map((customer) => `
        <tr>
            <td>${escapeHtml(customer.customerId || '')}</td>
            <td>${escapeHtml(customer.name || '')}</td>
            <td>${escapeHtml(customer.email || '-')}</td>
            <td>${escapeHtml(customer.phone || '-')}</td>
            <td>${escapeHtml(customer.accountType || 'General')}</td>
            <td>${Number(customer.vip) ? 'VIP' : 'Regular'}</td>
            <td>${escapeHtml((customer.registeredAt || '').slice(0, 10))}</td>
            <td>${Math.floor(Math.random() * 20) + 1}</td>
            <td>
                ${canEdit ? `<button class="action-btn" onclick="editCustomer('${escapeHtml(customer.customerId)}')">Edit</button>` : ''}
                ${canDelete ? `<button class="action-btn" onclick="deleteCustomer('${escapeHtml(customer.customerId)}')">Delete</button>` : ''}
            </td>
        </tr>
    `).join('');
}

async function editCustomer(customerId) {
    const customer = state.customers.find((item) => item.customerId === customerId);
    if (!customer) return;

    const newPhone = prompt('Update phone number:', customer.phone || '');
    if (newPhone === null) return;

    const newEmail = prompt('Update email address:', customer.email || '');
    if (newEmail === null) return;

    try {
        const data = await apiRequest('customer_update', 'POST', {
            customer_id: customerId,
            phone: newPhone,
            email: newEmail,
            account_type: customer.accountType || 'General'
        });

        state.customers = data.customers || state.customers;
        renderCustomersTable();
        showNotification('Customer updated.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function deleteCustomer(customerId) {
    if (!confirm(`Delete customer ${customerId}?`)) return;

    try {
        const data = await apiRequest('customer_delete', 'POST', { customer_id: customerId });
        state.customers = data.customers || [];
        state.queue = data.queue || [];
        state.kpis = data.kpis || state.kpis;

        renderCustomersTable();
        renderQueueTable();
        updateKPIs();
        showNotification('Customer deleted.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

function renderAppointmentsList() {
    const container = document.getElementById('appointments-list-container');
    if (!container) return;

    const filter = document.getElementById('appointment-filter')?.value || '';
    const dateFilter = document.getElementById('appointment-date')?.value || '';

    const visible = state.appointments.filter((appt) => {
        const byStatus = !filter || (filter === 'today' ? appt.date === new Date().toISOString().slice(0, 10) : appt.status === filter || (filter === 'upcoming' && appt.status === 'pending'));
        const byDate = !dateFilter || appt.date === dateFilter;
        return byStatus && byDate;
    });

    container.innerHTML = visible.map((appt) => `
        <div class="appointment-card" style="padding: 14px; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 10px; background: #fff;">
            <div style="display:flex; justify-content:space-between; gap:10px; align-items:center; flex-wrap:wrap;">
                <div>
                    <strong>${escapeHtml(appt.customerName)}</strong>
                    <p style="margin:6px 0 0; color:#64748b;">${escapeHtml(capitalize(appt.service))} on ${escapeHtml(appt.date)} at ${escapeHtml(appt.time)}</p>
                </div>
                <div>
                    <span class="status-badge ${escapeHtml(appt.status)}">${escapeHtml(appt.status.toUpperCase())}</span>
                </div>
            </div>
            <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
                <button class="action-btn" onclick="updateAppointmentStatus(${Number(appt.id)}, 'confirmed')">Confirm</button>
                <button class="action-btn" onclick="updateAppointmentStatus(${Number(appt.id)}, 'completed')">Complete</button>
                <button class="action-btn" onclick="updateAppointmentStatus(${Number(appt.id)}, 'cancelled')">Cancel</button>
                <button class="action-btn" onclick="deleteAppointment(${Number(appt.id)})">Delete</button>
            </div>
        </div>
    `).join('') || '<p style="color:#64748b;">No appointments found.</p>';
}

async function createAppointmentFlow() {
    if (!state.permissions.can_manage_appointments) {
        showNotification('You do not have access to create appointments.', 'error');
        return;
    }

    const customer_name = prompt('Customer name:');
    if (!customer_name) return;
    const service_type = prompt('Service type (deposits, withdrawals, account-opening, loan, enquiries):', 'enquiries');
    if (!service_type) return;
    const date = prompt('Date (YYYY-MM-DD):', new Date().toISOString().slice(0, 10));
    if (!date) return;
    const time = prompt('Time (HH:MM):', '10:00');
    if (!time) return;

    try {
        const data = await apiRequest('appointment_add', 'POST', {
            customer_name,
            service_type,
            date,
            time,
            notes: 'Created from dashboard'
        });

        state.appointments = data.appointments || state.appointments;
        renderAppointmentsList();
        showNotification('Appointment created.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function updateAppointmentStatus(appointmentId, status) {
    try {
        const data = await apiRequest('appointment_status', 'POST', {
            appointment_id: appointmentId,
            status
        });

        state.appointments = data.appointments || state.appointments;
        renderAppointmentsList();
        showNotification('Appointment updated.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function deleteAppointment(appointmentId) {
    if (!confirm('Delete this appointment?')) return;

    try {
        const data = await apiRequest('appointment_delete', 'POST', { appointment_id: appointmentId });
        state.appointments = data.appointments || state.appointments;
        renderAppointmentsList();
        showNotification('Appointment deleted.', 'success');
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

function renderUserTable() {
    const tbody = document.getElementById('user-table-body');
    if (!tbody) return;

    if (!state.permissions.can_manage_users) {
        tbody.innerHTML = '';
        return;
    }

    tbody.innerHTML = state.users.map((user) => `
        <tr>
            <td>U${String(user.id).padStart(3, '0')}</td>
            <td>${escapeHtml(user.name || '')}</td>
            <td>${escapeHtml(user.email || '')}</td>
            <td><span class="role-badge">${escapeHtml(user.role || '')}</span></td>
            <td>${escapeHtml(user.department || 'General')}</td>
            <td><span class="status-badge ${user.status === 'active' ? 'serving' : 'offline'}">${escapeHtml(String(user.status).toUpperCase())}</span></td>
            <td>${escapeHtml((user.lastLogin || '').replace('T', ' ').slice(0, 16) || 'Never')}</td>
            <td>
                <button class="action-btn" onclick="editUser(${Number(user.id)})">Edit</button>
                <button class="action-btn" onclick="resetPassword(${Number(user.id)})">Reset</button>
                <button class="action-btn" onclick="deactivateUser(${Number(user.id)})">Toggle</button>
            </td>
        </tr>
    `).join('');

    const addUserButton = document.querySelector('#user-management .btn.btn-primary');
    if (addUserButton && !addUserButton.dataset.bound) {
        addUserButton.addEventListener('click', createUserFlow);
        addUserButton.dataset.bound = '1';
    }
}

async function createUserFlow() {
    const name = prompt('New user full name:');
    if (!name) return;
    const email = prompt('Email address:');
    if (!email) return;
    const role = prompt('Role (Counter Staff, Branch Manager, System Administrator):', 'Counter Staff');
    if (!role) return;
    const department = prompt('Department:', 'Operations');
    if (!department) return;

    try {
        const data = await apiRequest('user_create', 'POST', {
            name,
            email,
            role,
            department,
            password: 'welcome123'
        });

        state.users = data.users || state.users;
        renderUserTable();
        showNotification('User created with temporary password: welcome123', 'success');

        await refreshAdminTables();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function refreshAdminTables() {
    if (!state.permissions.can_manage_users) return;

    try {
        const data = await apiRequest('refresh_admin_data');
        state.users = data.users || state.users;
        state.auditLogs = data.auditLogs || state.auditLogs;
        renderUserTable();
        renderAuditTable();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function editUser(userId) {
    const user = state.users.find((row) => Number(row.id) === Number(userId));
    if (!user) return;

    const role = prompt('Update role (Counter Staff, Branch Manager, System Administrator):', user.role || 'Counter Staff');
    if (!role) return;

    try {
        const data = await apiRequest('user_update_role', 'POST', {
            user_id: userId,
            role
        });

        state.users = data.users || state.users;
        renderUserTable();
        showNotification('User role updated.', 'success');
        await refreshAdminTables();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function resetPassword(userId) {
    try {
        const data = await apiRequest('user_reset_password', 'POST', { user_id: userId });
        state.users = data.users || state.users;
        renderUserTable();
        showNotification('Password reset to welcome123.', 'success');
        await refreshAdminTables();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

async function deactivateUser(userId) {
    try {
        const data = await apiRequest('user_toggle_status', 'POST', { user_id: userId });
        state.users = data.users || state.users;
        renderUserTable();
        showNotification('User status updated.', 'success');
        await refreshAdminTables();
    } catch (error) {
        showNotification(error.message, 'error');
    }
}

function renderAuditTable() {
    const tbody = document.getElementById('audit-table-body');
    if (!tbody) return;

    tbody.innerHTML = (state.auditLogs || []).map((row) => `
        <tr>
            <td>${escapeHtml(String(row.timestamp || '').replace('T', ' ').slice(0, 19))}</td>
            <td>${escapeHtml(row.userName || 'System')}</td>
            <td>${escapeHtml(row.action || '')}</td>
            <td>${escapeHtml(row.entityType || '')}</td>
            <td>${escapeHtml(row.details || '')}</td>
            <td>${escapeHtml(row.ipAddress || '-')}</td>
            <td><span class="status-badge serving">SUCCESS</span></td>
        </tr>
    `).join('') || '<tr><td colspan="7">No audit logs yet.</td></tr>';
}

function renderAnalyticsCharts() {
    if (typeof Chart === 'undefined') return;

    const labels = state.analytics.dailyVolume.map((row) => row.day);
    const values = state.analytics.dailyVolume.map((row) => Number(row.total));

    const chartDaily = document.getElementById('chart-daily-volume');
    if (chartDaily) {
        if (state.charts.daily) state.charts.daily.destroy();
        state.charts.daily = new Chart(chartDaily, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Daily Volume',
                    data: values,
                    backgroundColor: '#2563eb'
                }]
            },
            options: { responsive: true }
        });
    }

    const serviceLabels = state.analytics.serviceDistribution.map((row) => capitalize(row.service));
    const serviceValues = state.analytics.serviceDistribution.map((row) => Number(row.total));

    const chartService = document.getElementById('chart-service-distribution');
    if (chartService) {
        if (state.charts.service) state.charts.service.destroy();
        state.charts.service = new Chart(chartService, {
            type: 'doughnut',
            data: {
                labels: serviceLabels,
                datasets: [{
                    data: serviceValues,
                    backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#64748b']
                }]
            },
            options: { responsive: true }
        });
    }

    const chartFlow = document.getElementById('chart-customer-flow');
    if (chartFlow) {
        if (state.charts.flow) state.charts.flow.destroy();
        state.charts.flow = new Chart(chartFlow, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Arrivals',
                    data: values,
                    borderColor: '#1e3a8a',
                    backgroundColor: 'rgba(37,99,235,0.15)',
                    tension: 0.35,
                    fill: true
                }]
            },
            options: { responsive: true }
        });
    }
}

function handleGlobalSearch(event) {
    const term = String(event.target.value || '').trim().toLowerCase();
    if (!term) {
        removeSearchDropdown();
        return;
    }

    const index = [
        ...state.customers.map((item) => ({ type: 'customer', id: item.customerId, label: item.name, section: 'customers' })),
        ...state.queue.map((item) => ({ type: 'queue', id: item.customerId, label: item.customerName, section: 'queue-management' })),
        ...state.users.map((item) => ({ type: 'user', id: item.id, label: item.name, section: 'user-management' }))
    ];

    const results = index.filter((item) => {
        const label = String(item.label || '').toLowerCase();
        const id = String(item.id || '').toLowerCase();
        return label.includes(term) || id.includes(term);
    }).slice(0, 8);

    const wrapper = document.querySelector('.search-bar');
    if (!wrapper) return;

    removeSearchDropdown();

    const dropdown = document.createElement('div');
    dropdown.id = 'search-results-dropdown';
    dropdown.style.cssText = 'position:absolute;left:0;right:0;top:100%;background:#fff;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 8px 8px;z-index:1200;max-height:240px;overflow:auto;';

    dropdown.innerHTML = results.length ? results.map((row) => `
        <div style="padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;" data-section="${escapeHtml(row.section)}">
            <strong>${escapeHtml(row.label)}</strong><br>
            <small style="color:#64748b;">${escapeHtml(row.type)} - ${escapeHtml(String(row.id))}</small>
        </div>
    `).join('') : '<div style="padding:10px 12px;color:#64748b;">No results found.</div>';

    dropdown.querySelectorAll('[data-section]').forEach((node) => {
        node.addEventListener('click', () => {
            switchSection(node.getAttribute('data-section'));
            removeSearchDropdown();
            document.getElementById('global-search').value = '';
        });
    });

    wrapper.appendChild(dropdown);
}

function removeSearchDropdown() {
    const dropdown = document.getElementById('search-results-dropdown');
    if (dropdown) dropdown.remove();
}

function toggleNotificationsPanel() {
    let panel = document.getElementById('notifications-dropdown');
    if (!panel) return;

    panel.classList.toggle('active');
    panel.style.display = panel.classList.contains('active') ? 'block' : 'none';

    if (panel.classList.contains('active')) {
        panel.querySelector('.notifications-list').innerHTML = state.notifications.map((notif) => `
            <div style="padding:10px 12px;border-bottom:1px solid #e2e8f0;">
                <strong>${escapeHtml(notif.title || '')}</strong>
                <p style="margin:5px 0 0;color:#64748b;font-size:12px;">${escapeHtml(notif.message || '')}</p>
            </div>
        `).join('') || '<div style="padding:10px 12px;color:#64748b;">No notifications.</div>';
    }
}

function renderNotificationsBadge() {
    const badge = document.querySelector('.notifications-btn .badge');
    if (!badge) return;

    const unread = state.notifications.filter((item) => !Number(item.isRead)).length;
    badge.textContent = unread;
    badge.style.display = unread ? 'flex' : 'none';
}

function updateTime() {
    const now = new Date();
    const node = document.getElementById('current-time');
    if (node) node.textContent = now.toLocaleTimeString();
}

function exportSnapshot() {
    const snapshot = {
        exportedAt: new Date().toISOString(),
        user: state.user,
        queue: state.queue,
        customers: state.customers,
        appointments: state.appointments,
        users: state.users,
        auditLogs: state.auditLogs
    };

    const blob = new Blob([JSON.stringify(snapshot, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `xank-export-${Date.now()}.json`;
    link.click();
    URL.revokeObjectURL(url);
    showNotification('Data export generated.', 'success');
}

function showNotification(message, type = 'success') {
    const color = type === 'error' ? '#ef4444' : type === 'warning' ? '#f59e0b' : '#10b981';

    const note = document.createElement('div');
    note.style.cssText = `position:fixed;top:20px;right:20px;background:${color};color:#fff;padding:12px 16px;border-radius:8px;z-index:3000;box-shadow:0 6px 20px rgba(0,0,0,0.18);`;
    note.textContent = message;

    document.body.appendChild(note);
    setTimeout(() => {
        note.style.opacity = '0';
        note.style.transition = 'opacity .2s ease';
        setTimeout(() => note.remove(), 220);
    }, 2500);
}

function openHelpModal(topic) {
    const help = {
        'getting-started': 'Xank supports role-based queue operations with live data.',
        'analytics-guide': 'Analytics are generated from queue and appointment activity.',
        'staff-features': 'Staff can manage live queue and complete service transactions.',
        'sla-guide': 'SLA status is estimated from current wait times and active counters.',
        'customer-guide': 'Managers and admins can edit or remove customer records.',
        'troubleshooting': 'Refresh data and verify session is active for real-time updates.'
    };

    alert(help[topic] || 'Help topic not found.');
}

function openModal(modalId) {
    document.getElementById(modalId)?.classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId)?.classList.remove('active');
}

function formatWait(minutes) {
    const value = Number(minutes || 0);
    return value < 60 ? `${value}m` : `${Math.floor(value / 60)}h ${value % 60}m`;
}

function capitalize(value) {
    return String(value || '')
        .replace(/-/g, ' ')
        .replace(/\b\w/g, (match) => match.toUpperCase());
}

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
