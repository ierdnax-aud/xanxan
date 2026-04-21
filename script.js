// ==================== Customer Data Management ====================
let customers = [
    { id: 'C001', name: 'John Smith', service: 'deposits', priority: 'normal', detectionTime: null, status: 'waiting' },
    { id: 'C002', name: 'Sarah Johnson', service: 'withdrawals', priority: 'normal', detectionTime: null, status: 'waiting' },
    { id: 'C003', name: 'Robert Williams', service: 'complaints', priority: 'high', detectionTime: null, status: 'waiting' },
    { id: 'C004', name: 'Emily Brown', service: 'enquiries', priority: 'normal', detectionTime: null, status: 'served' },
];

let detectionLog = [];
let isDetectionActive = false;

// Counter Status Data
const counters = [
    { number: 1, status: 'serving', currentCustomer: 'Sarah Johnson', waitingQueue: 3 },
    { number: 2, status: 'idle', currentCustomer: null, waitingQueue: 2 },
    { number: 3, status: 'serving', currentCustomer: 'Robert Williams', waitingQueue: 5 },
    { number: 4, status: 'busy', currentCustomer: 'John Smith', waitingQueue: 4 },
];

// ==================== Utility Functions ====================
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    notification.textContent = message;
    notification.className = `notification show ${type}`;

    setTimeout(() => {
        notification.classList.remove('show');
    }, 3000);
}

function getCurrentTimeString() {
    const now = new Date();
    return now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

function getCurrentDateString() {
    const now = new Date();
    return now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
}

function formatTime(date) {
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

function calculateWaitTime(minute) {
    const hours = Math.floor(minute / 60);
    const mins = minute % 60;
    if (hours > 0) {
        return `${hours}h ${mins}m`;
    }
    return `${mins}m`;
}

// ==================== Time Display Update ====================
function updateTimeDisplay() {
    document.getElementById('current-time').textContent = getCurrentTimeString();
    document.getElementById('current-date').textContent = getCurrentDateString();
}

setInterval(updateTimeDisplay, 1000);
updateTimeDisplay();

// ==================== Dashboard Statistics ====================
function updateDashboardStats() {
    const totalCustomers = customers.length;
    const waitingCustomers = customers.filter(c => c.status === 'waiting').length;
    const servedCustomers = customers.filter(c => c.status === 'served').length;

    document.getElementById('total-customers').textContent = totalCustomers;
    document.getElementById('waiting-customers').textContent = waitingCustomers;
    document.getElementById('served-customers').textContent = servedCustomers;

    // Calculate average wait time
    const avgWaitTime = Math.floor(Math.random() * (5 - 2) + 2) * 60 + Math.floor(Math.random() * 60);
    document.getElementById('avg-wait-time').textContent = calculateWaitTime(avgWaitTime);
}

// ==================== Counter Display ====================
function renderCounters() {
    const container = document.getElementById('counters-container');
    container.innerHTML = '';

    counters.forEach(counter => {
        const card = document.createElement('div');
        card.className = 'counter-card';
        card.innerHTML = `
            <div class="counter-number">Counter ${counter.number}</div>
            <div class="counter-status ${counter.status}">${counter.status.charAt(0).toUpperCase() + counter.status.slice(1)}</div>
            <div class="counter-queue">Queue: ${counter.waitingQueue}</div>
            ${counter.currentCustomer ? `<small style="color: #6b7280;">${counter.currentCustomer}</small>` : ''}
        `;

        card.addEventListener('click', () => {
            showNotification(`Counter ${counter.number} - Status: ${counter.status}`, 'success');
        });

        container.appendChild(card);
    });
}

// ==================== Detection System ====================
function simulateDetection() {
    if (!isDetectionActive) return;

    const undetectedCustomers = customers.filter(c => !c.detectionTime);

    if (undetectedCustomers.length > 0) {
        const randomCustomer = undetectedCustomers[Math.floor(Math.random() * undetectedCustomers.length)];
        const now = new Date();
        randomCustomer.detectionTime = now;

        // Add to detection log
        detectionLog.unshift({
            customer: randomCustomer.name,
            id: randomCustomer.id,
            service: randomCustomer.service,
            time: now,
            status: 'detected'
        });

        // Show notification
        showNotification(`📍 Customer Detected: ${randomCustomer.name}`, 'success');

        // Limit log to 20 items
        if (detectionLog.length > 20) {
            detectionLog.pop();
        }

        renderDetectionList();
    }
}

function renderDetectionList() {
    const list = document.getElementById('detection-list');

    if (detectionLog.length === 0) {
        list.innerHTML = `
            <div class="empty-state">
                <p>🔍 Waiting for customer detection...</p>
                <small>Click "Start Detection" to begin</small>
            </div>
        `;
        return;
    }

    list.innerHTML = detectionLog.map(log => `
        <div class="detection-item new">
            <div class="detection-info">
                <span class="customer-name">${log.customer}</span>
                <span class="customer-id">ID: ${log.id} | Service: ${log.service}</span>
            </div>
            <div class="detection-time">${formatTime(log.time)}</div>
        </div>
    `).join('');
}

// ==================== Queue Display ====================
function renderQueueList() {
    const list = document.getElementById('queue-list');
    let position = 1;

    const filteredCustomers = customers.filter(c => c.status === 'waiting');

    if (filteredCustomers.length === 0) {
        list.innerHTML = '<div class="empty-state"><p>✓ No customers in queue</p></div>';
        return;
    }

    list.innerHTML = filteredCustomers.map(customer => `
        <div class="queue-item priority-${customer.priority}">
            <div class="queue-position">${position++}</div>
            <div class="queue-item-info">
                <div class="queue-name">${customer.name}</div>
                <div class="queue-service">Service: ${customer.service.charAt(0).toUpperCase() + customer.service.slice(1)}</div>
            </div>
            <div class="queue-time">${customer.detectionTime ? formatTime(customer.detectionTime) : 'Queued'}</div>
        </div>
    `).join('');
}

// ==================== Event Listeners ====================

// Start Detection Button
document.getElementById('detect-btn').addEventListener('click', function() {
    isDetectionActive = !isDetectionActive;

    if (isDetectionActive) {
        this.textContent = 'Stop Detection';
        this.style.background = '#ef4444';
        showNotification('Detection System Started ✓', 'success');

        // Simulate detection every 3 seconds
        const detectionInterval = setInterval(() => {
            if (!isDetectionActive) {
                clearInterval(detectionInterval);
                return;
            }
            simulateDetection();
        }, 3000);
    } else {
        this.textContent = 'Start Detection';
        this.style.background = '#2563eb';
        showNotification('Detection System Stopped', 'warning');
    }
});

// Manual Entry Button and Modal
const modal = document.getElementById('modal');
const manualEntryBtn = document.getElementById('manual-entry-btn');
const closeButtons = document.querySelectorAll('.close-modal');
const manualForm = document.getElementById('manual-form');

manualEntryBtn.addEventListener('click', () => {
    modal.classList.add('active');
});

closeButtons.forEach(btn => {
    btn.addEventListener('click', () => {
        modal.classList.remove('active');
    });
});

modal.addEventListener('click', (e) => {
    if (e.target === modal) {
        modal.classList.remove('active');
    }
});

// Manual Form Submission
manualForm.addEventListener('submit', (e) => {
    e.preventDefault();

    const name = document.getElementById('customer-name').value;
    const id = document.getElementById('customer-id').value;
    const service = document.getElementById('service-type').value;
    const priority = document.getElementById('priority').value;

    // Add to customers array
    customers.push({
        id: id,
        name: name,
        service: service,
        priority: priority,
        detectionTime: new Date(),
        status: 'waiting'
    });

    // Add to detection log
    detectionLog.unshift({
        customer: name,
        id: id,
        service: service,
        time: new Date(),
        status: 'detected'
    });

    showNotification(`✓ ${name} added to queue successfully!`, 'success');

    // Reset form and close modal
    manualForm.reset();
    modal.classList.remove('active');

    // Update displays
    renderDetectionList();
    renderQueueList();
    updateDashboardStats();
});

// Refresh Button
document.getElementById('refresh-btn').addEventListener('click', () => {
    renderCounters();
    renderDetectionList();
    renderQueueList();
    updateDashboardStats();
    showNotification('Data refreshed ✓', 'success');
});

// Tab Switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const tabName = btn.dataset.tab;
        showNotification(`Showing ${tabName.replace('-', ' ')} queue`, 'success');
    });
});

// Search Functionality
document.getElementById('search-customer').addEventListener('keyup', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    const items = document.querySelectorAll('.detection-item');

    items.forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(searchTerm) ? 'flex' : 'none';
    });
});

// ==================== Initialize ====================
document.addEventListener('DOMContentLoaded', () => {
    renderCounters();
    renderDetectionList();
    renderQueueList();
    updateDashboardStats();

    // Update stats every 5 seconds
    setInterval(updateDashboardStats, 5000);

    // Auto-update detection when new customers added
    setInterval(() => {
        if (isDetectionActive) {
            // Randomly update counter statuses
            const randomCounter = counters[Math.floor(Math.random() * counters.length)];
            const statuses = ['serving', 'idle', 'busy'];
            randomCounter.status = statuses[Math.floor(Math.random() * statuses.length)];
            renderCounters();
        }
    }, 8000);
});
