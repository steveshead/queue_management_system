<?php
// Require admin authentication
require_once 'config/auth.php';
Auth::requireAdmin();

$currentAdmin = Auth::getCurrentAdmin();

// Handle settings update
$settingsMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    require_once 'config/database.php';

    // Validate CSRF token
    if (!Auth::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $settingsMessage = 'Security token validation failed. Please try again.';
    } else {
        try {
            $queueManager = new QueueManager();

            $timePerCustomer = (int)($_POST['estimated_time_per_customer'] ?? 15);
            $maxQueueSize = (int)($_POST['max_queue_size'] ?? 50);

            // Validate inputs
            if ($timePerCustomer < 1 || $timePerCustomer > 120) {
                throw new Exception('Wait time must be between 1 and 120 minutes');
            }

            if ($maxQueueSize < 1 || $maxQueueSize > 500) {
                throw new Exception('Max queue size must be between 1 and 500');
            }

            // Update settings
            $queueManager->updateSetting('estimated_time_per_customer', $timePerCustomer);
            $queueManager->updateSetting('max_queue_size', $maxQueueSize);

            $settingsMessage = 'Settings updated successfully!';

        } catch (Exception $e) {
            $settingsMessage = 'Error: ' . $e->getMessage();
        }
    }
}

// Load current settings
require_once 'config/database.php';
$queueManager = new QueueManager();
$currentTimePerCustomer = $queueManager->getSetting('estimated_time_per_customer', 15);
$currentMaxQueueSize = $queueManager->getSetting('max_queue_size', 50);
$isQueuePaused = $queueManager->isQueuePaused();
$csrfToken = Auth::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Queue Management</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="admin-page">
<div class="header">
    <h1>Queue Management Admin</h1>
    <p>Manage customer queue and service status</p>
</div>

<div class="container-with-footer">
    <div class="nav-links">
        <a href="index.php">Customer Registration</a>
        <a href="queue-display.php" target="_blank">Public Display</a>
        <a href="#" onclick="refreshQueue()">Refresh Data</a>
        <a href="#" onclick="showKeyboardShortcuts(); return false;" title="Keyboard Shortcuts">
            ⌨️ Shortcuts (?)
        </a>
    </div>

    <div class="notification" id="notification"></div>

    <?php if ($isQueuePaused): ?>
        <div class="pause-notice" id="pauseNotice">
            ⏸️ QUEUE IS CURRENTLY PAUSED - New customers cannot join
        </div>
    <?php else: ?>
        <div class="pause-notice" id="pauseNotice" style="display: none;">
            ⏸️ QUEUE IS CURRENTLY PAUSED - New customers cannot join
        </div>
    <?php endif; ?>

    <?php if (!empty($settingsMessage)): ?>
        <div class="settings-message">
            <?php echo htmlspecialchars($settingsMessage); ?>
        </div>
    <?php endif; ?>

    <div class="search-bar">
        <input type="text" class="search-input" id="searchInput" placeholder="Search customers by name or phone...">
        <button class="btn btn-primary" onclick="searchCustomers()">🔍 Search</button>
        <button class="btn btn-secondary" onclick="clearSearch()">Clear</button>
    </div>

    <div class="bulk-actions" id="bulkActions">
        <span class="selected-count" id="selectedCount">0 customers selected</span>
        <button class="btn btn-danger btn-sm" onclick="bulkRemoveCustomers()">Remove Selected</button>
        <button class="btn btn-secondary btn-sm" onclick="clearSelection()">Clear Selection</button>
    </div>

    <div class="settings-section">
        <div class="settings-header">
            <h3>Queue Settings</h3>
            <span style="font-size: 14px; color: #666;">Configure wait times and limits</span>
        </div>
        <div class="settings-body">
            <form method="POST" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="form-group-inline">
                    <label for="estimated_time_per_customer">Minutes per Customer</label>
                    <input type="number" id="estimated_time_per_customer" name="estimated_time_per_customer"
                           value="<?php echo htmlspecialchars($currentTimePerCustomer); ?>"
                           min="1" max="120" required>
                </div>
                <div class="form-group-inline">
                    <label for="max_queue_size">Max Queue Size</label>
                    <input type="number" id="max_queue_size" name="max_queue_size"
                           value="<?php echo htmlspecialchars($currentMaxQueueSize); ?>"
                           min="1" max="500" required>
                </div>
                <button type="submit" name="update_settings" class="btn btn-primary btn-sm-settings">
                    💾 Save Settings
                </button>
                <button type="button" class="btn <?php echo $isQueuePaused ? 'btn-success' : 'btn-warning'; ?>"
                        onclick="toggleQueuePause()" id="pauseBtn">
                    <?php echo $isQueuePaused ? '▶️ Resume Queue' : '⏸️ Pause Queue'; ?>
                </button>
            </form>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number" id="totalWaiting">0</div>
            <div class="stat-label">Waiting</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="currentlyServing">0</div>
            <div class="stat-label">Currently Serving</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="avgWaitTime">0</div>
            <div class="stat-label">Avg Wait (min)</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" id="totalInQueue">0</div>
            <div class="stat-label">Total in Queue</div>
        </div>
    </div>

    <div class="actions-bar">
        <button class="btn btn-primary" onclick="refreshQueue()">
            🔄 Refresh Queue
        </button>
        <button class="btn btn-success" onclick="callNext()" id="callNextBtn">
            📢 Call Next Customer
        </button>
        <button class="btn btn-warning" onclick="clearCompleted()">
            🗑️ Clear Completed
        </button>
        <button class="btn btn-danger" onclick="clearAll()">
            ⚠️ Clear All Queue
        </button>
        <a href="queue-display.php" class="btn btn-primary" target="_blank">
            📺 View Public Display
        </a>
    </div>

    <div class="queue-table">
        <div class="table-header">
            <h2>Current Queue Management</h2>
        </div>
        <div class="table-container">
            <div class="loading" id="loading">Loading queue...</div>
            <table id="queueTable" style="display: none;">
                <thead>
                <tr>
                    <th class="checkbox-column">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                    </th>
                    <th>Position</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Service Type</th>
                    <th>Status</th>
                    <th>Wait Time</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody id="queueTableBody">
                </tbody>
            </table>
            <div class="empty-state" id="emptyState" style="display: none;">
                <h3>Queue is Empty</h3>
                <p>No customers in queue at this time</p>
                <p><a href="index.php">Send customers to the registration page</a></p>
            </div>
        </div>
    </div>
</div>

<!-- Add Note Modal -->
<div id="noteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Note for Customer</h3>
        </div>
        <div class="modal-body">
            <input type="hidden" id="noteCustomerId">
            <p><strong>Customer:</strong> <span id="noteCustomerName"></span></p>
            <textarea class="form-control" id="noteText" placeholder="Enter notes about this customer's service..." maxlength="500"></textarea>
            <small>Maximum 500 characters</small>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="saveNote()">Save Note</button>
            <button class="btn btn-secondary" onclick="closeNoteModal()">Cancel</button>
        </div>
    </div>
</div>

<div class="footer">
    <div class="footer-left">
        Logged in as: <strong><?php echo htmlspecialchars($currentAdmin['name'] ?: $currentAdmin['username']); ?></strong>
    </div>
    <div class="footer-right">
        <a href="change-password.php" class="footer-btn footer-btn-secondary">
            🔑 Change Password
        </a>
        <a href="logout.php" class="footer-btn footer-btn-danger" onclick="return confirm('Are you sure you want to logout?')">
            🚪 Logout
        </a>
    </div>
</div>

<script>
    let currentQueue = [];
    let updateInterval;
    let selectedCustomers = new Set();
    let isQueuePaused = <?php echo $isQueuePaused ? 'true' : 'false'; ?>;
    const csrfToken = '<?php echo $csrfToken; ?>';

    // Simple notification sound
    function playNotificationSound() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        } catch (e) {
            console.log('Audio notification not supported');
        }
    }

    async function refreshQueue() {
        const loading = document.getElementById('loading');
        loading.style.display = 'block';

        try {
            console.log('Fetching queue data...');
            const response = await fetch('api/get-queue.php');

            // Check if response is ok
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log('Queue data received:', data);

            if (data.success) {
                currentQueue = data.queue;
                displayQueue(data.queue);
                updateStats(data.queue);
                // Removed auto-notification on refresh
            } else {
                showNotification('Failed to load queue: ' + data.message, 'error');
                loading.style.display = 'none';
            }
        } catch (error) {
            showNotification('Network error while loading queue: ' + error.message, 'error');
            console.error('Error details:', error);
            loading.style.display = 'none';
        }
    }

    function displayQueue(queue) {
        const loading = document.getElementById('loading');
        const queueTable = document.getElementById('queueTable');
        const emptyState = document.getElementById('emptyState');
        const tableBody = document.getElementById('queueTableBody');

        loading.style.display = 'none';

        if (queue.length === 0) {
            queueTable.style.display = 'none';
            emptyState.style.display = 'block';
            return;
        }

        emptyState.style.display = 'none';
        queueTable.style.display = 'table';

        // Sort queue by position
        queue.sort((a, b) => a.position - b.position);

        tableBody.innerHTML = queue.map(customer => {
            const waitTime = calculateWaitTime(customer.position, customer.status);
            const isSelected = selectedCustomers.has(customer.id);

            return `
                    <tr class="${customer.status === 'serving' ? 'serving-row' : ''} ${isSelected ? 'selected' : ''}">
                        <td class="checkbox-column">
                            <input type="checkbox" class="customer-checkbox" value="${customer.id}"
                                   ${isSelected ? 'checked' : ''} onchange="toggleCustomerSelection(${customer.id})">
                        </td>
                        <td><span class="position-number">#${customer.position}</span></td>
                        <td><span class="customer-name">${customer.name}</span></td>
                        <td>${customer.phone || 'N/A'}</td>
                        <td><span class="service-type">${customer.service_type}</span></td>
                        <td>
                            <span class="status-badge status-${customer.status}">
                                ${customer.status}
                            </span>
                        </td>
                        <td><span class="time-display">${waitTime} min</span></td>
                        <td>
                            <span class="notes-display" title="${customer.notes || 'No notes'}" style="cursor: pointer;">
                                ${customer.notes ? '📝 ' + (customer.notes.length > 20 ? customer.notes.substring(0, 20) + '...' : customer.notes) : '➕ Add note'}
                            </span>
                        </td>
                        <td class="customer-actions">
                            ${generateActionButtons(customer)}
                        </td>
                    </tr>
                `;
        }).join('');
    }

    function generateActionButtons(customer) {
        let buttons = '';

        if (customer.status === 'waiting') {
            buttons += `<button class="btn btn-success btn-sm" onclick="serveCustomer(${customer.id}, '${customer.name}')">
                    Serve
                </button>`;
        }

        if (customer.status === 'serving') {
            buttons += `<button class="btn btn-primary btn-sm" onclick="completeCustomer(${customer.id}, '${customer.name}')">
                    Complete
                </button>`;
        }

        buttons += `
                <button class="btn btn-secondary btn-sm" onclick="openNoteModal(${customer.id}, '${customer.name}', '${(customer.notes || '').replace(/'/g, '\\\'')}')" title="Add/Edit Note">
                    Add Note
                </button>
                <button class="btn btn-warning btn-sm" onclick="markNoShow(${customer.id}, '${customer.name}')" title="No Show">
                    No Show
                </button>
                <button class="btn btn-danger btn-sm" onclick="removeCustomer(${customer.id}, '${customer.name}')">
                    Remove User
                </button>
                <button class="btn btn-secondary btn-sm" onclick="printTicket(${customer.id})" title="Print Ticket">
                    Print Ticket
                </button>
            `;

        return buttons;
    }

    function calculateWaitTime(position, status) {
        if (status === 'serving') return 'Now';
        if (status === 'completed') return 'Done';
        if (status === 'no_show') return 'No Show';

        const estimatedMinutesPerCustomer = <?php echo $currentTimePerCustomer; ?>;
        return Math.max(0, (position - 1) * estimatedMinutesPerCustomer);
    }

    function updateStats(queue) {
        const waiting = queue.filter(c => c.status === 'waiting').length;
        const serving = queue.filter(c => c.status === 'serving').length;
        const total = queue.length;

        const waitingCustomers = queue.filter(c => c.status === 'waiting');
        const avgWait = waitingCustomers.length > 0 ?
            Math.round(waitingCustomers.reduce((sum, c) => sum + calculateWaitTime(c.position, c.status), 0) / waitingCustomers.length) : 0;

        document.getElementById('totalWaiting').textContent = waiting;
        document.getElementById('currentlyServing').textContent = serving;
        document.getElementById('avgWaitTime').textContent = avgWait;
        document.getElementById('totalInQueue').textContent = total;

        // Update page title with queue count
        document.title = `(${waiting}) Queue Admin - ${total} Total`;

        const callNextBtn = document.getElementById('callNextBtn');
        const nextCustomer = queue.find(c => c.status === 'waiting');
        if (nextCustomer && !isQueuePaused) {
            callNextBtn.textContent = `📢 Call ${nextCustomer.name}`;
            callNextBtn.disabled = false;
        } else {
            callNextBtn.textContent = isQueuePaused ? '⏸️ Queue Paused' : '📢 No Customers Waiting';
            callNextBtn.disabled = true;
        }
    }

    // Selection management
    function toggleSelectAll() {
        const selectAllCheckbox = document.getElementById('selectAll');
        const customerCheckboxes = document.querySelectorAll('.customer-checkbox');

        selectedCustomers.clear();

        if (selectAllCheckbox.checked) {
            customerCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
                selectedCustomers.add(parseInt(checkbox.value));
            });
        } else {
            customerCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
        }

        updateBulkActions();
    }

    function toggleCustomerSelection(customerId) {
        if (selectedCustomers.has(customerId)) {
            selectedCustomers.delete(customerId);
        } else {
            selectedCustomers.add(customerId);
        }

        updateBulkActions();

        const totalCheckboxes = document.querySelectorAll('.customer-checkbox').length;
        const selectAllCheckbox = document.getElementById('selectAll');
        selectAllCheckbox.checked = selectedCustomers.size === totalCheckboxes;
    }

    function updateBulkActions() {
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');

        if (selectedCustomers.size > 0) {
            bulkActions.classList.add('show');
            selectedCount.textContent = `${selectedCustomers.size} customer${selectedCustomers.size > 1 ? 's' : ''} selected`;
        } else {
            bulkActions.classList.remove('show');
        }
    }

    function clearSelection() {
        selectedCustomers.clear();
        document.querySelectorAll('.customer-checkbox').forEach(checkbox => {
            checkbox.checked = false;
        });
        document.getElementById('selectAll').checked = false;
        updateBulkActions();
    }

    // Customer actions
    async function serveCustomer(id, name) {
        if (!confirm(`Mark ${name} as currently being served?`)) return;

        try {
            const response = await fetch('api/update-status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${id}&status=serving`
            });

            const result = await response.json();
            if (result.success) {
                showNotification(`${name} is now being served`, 'success');
                playNotificationSound();
                refreshQueue();
            } else {
                showNotification('Failed to update customer status: ' + result.message, 'error');
            }
        } catch (error) {
            showNotification('Network error while updating status', 'error');
        }
    }

    async function completeCustomer(id, name) {
        if (!confirm(`Mark service for ${name} as completed?`)) return;

        try {
            const response = await fetch('api/update-status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${id}&status=completed`
            });

            const result = await response.json();
            if (result.success) {
                showNotification(`Service completed for ${name}`, 'success');
                refreshQueue();
            } else {
                showNotification('Failed to complete customer service', 'error');
            }
        } catch (error) {
            showNotification('Network error while completing customer', 'error');
        }
    }

    async function removeCustomer(id, name) {
        if (!confirm(`Remove ${name} from the queue? This cannot be undone.`)) return;

        try {
            const response = await fetch('api/remove-customer.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${id}`
            });

            const result = await response.json();
            if (result.success) {
                showNotification(`${name} removed from queue`, 'success');
                selectedCustomers.delete(id);
                refreshQueue();
            } else {
                showNotification('Failed to remove customer', 'error');
            }
        } catch (error) {
            showNotification('Network error while removing customer', 'error');
        }
    }

    async function markNoShow(id, name) {
        if (!confirm(`Mark ${name} as no-show? They will be removed from the queue.`)) return;

        try {
            const response = await fetch('api/bulk-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=mark_no_show&customer_id=${id}&csrf_token=${csrfToken}`
            });

            const result = await response.json();
            if (result.success) {
                showNotification(`${name} marked as no-show`, 'success');
                refreshQueue();
            } else {
                showNotification('Failed to mark customer as no-show', 'error');
            }
        } catch (error) {
            showNotification('Network error while marking no-show', 'error');
        }
    }

    function printTicket(id) {
        const customer = currentQueue.find(c => c.id === id);
        if (customer) {
            const url = `print-ticket.php?id=${id}&ticket=${customer.position}`;
            window.open(url, 'printTicket', 'width=400,height=600,scrollbars=yes,resizable=yes');
        }
    }

    // Bulk actions
    async function bulkRemoveCustomers() {
        if (selectedCustomers.size === 0) {
            showNotification('No customers selected', 'error');
            return;
        }

        if (!confirm(`Remove ${selectedCustomers.size} selected customers from the queue? This cannot be undone.`)) return;

        try {
            const response = await fetch('api/bulk-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=bulk_remove&customer_ids=${JSON.stringify([...selectedCustomers])}&csrf_token=${csrfToken}`
            });

            const result = await response.json();
            if (result.success) {
                showNotification(`Successfully removed ${result.removed_count} customers`, 'success');
                clearSelection();
                refreshQueue();
            } else {
                showNotification('Failed to remove customers: ' + result.message, 'error');
            }
        } catch (error) {
            showNotification('Network error while removing customers', 'error');
        }
    }

    // Search functionality
    async function searchCustomers() {
        const searchTerm = document.getElementById('searchInput').value.trim();
        if (searchTerm.length < 2) {
            showNotification('Search term must be at least 2 characters', 'error');
            return;
        }

        try {
            const response = await fetch('api/bulk-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=search&search_term=${encodeURIComponent(searchTerm)}&csrf_token=${csrfToken}`
            });

            const result = await response.json();
            if (result.success) {
                displayQueue(result.results);
                showNotification(`Found ${result.count} matching customers`, 'success');
            } else {
                showNotification('Search failed: ' + result.message, 'error');
            }
        } catch (error) {
            showNotification('Network error during search', 'error');
        }
    }

    function clearSearch() {
        document.getElementById('searchInput').value = '';
        refreshQueue();
    }

    // Queue pause/resume
    async function toggleQueuePause() {
        const willPause = !isQueuePaused;

        try {
            const response = await fetch('api/bulk-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=pause_queue&paused=${willPause}&csrf_token=${csrfToken}`
            });

            const result = await response.json();
            if (result.success) {
                isQueuePaused = result.paused;
                const pauseBtn = document.getElementById('pauseBtn');
                const pauseNotice = document.getElementById('pauseNotice');

                if (isQueuePaused) {
                    pauseBtn.textContent = '▶️ Resume Queue';
                    pauseBtn.className = 'btn btn-success btn-sm-settings';
                    pauseNotice.style.display = 'block'; // Show the notice
                    showNotification('Queue paused - new customers cannot join', 'success');
                } else {
                    pauseBtn.textContent = '⏸️ Pause Queue';
                    pauseBtn.className = 'btn btn-warning btn-sm-settings';
                    pauseNotice.style.display = 'none'; // Hide the notice
                    showNotification('Queue resumed - accepting new customers', 'success');
                }

                // Refresh queue to update UI
                refreshQueue();
            } else {
                showNotification('Failed to update queue status', 'error');
            }
        } catch (error) {
            showNotification('Network error while updating queue status', 'error');
        }
    }

    // Notes modal
    function openNoteModal(customerId, customerName, currentNote = '') {
        document.getElementById('noteCustomerId').value = customerId;
        document.getElementById('noteCustomerName').textContent = customerName;
        document.getElementById('noteText').value = currentNote;
        document.getElementById('noteModal').style.display = 'block';
    }

    function closeNoteModal() {
        document.getElementById('noteModal').style.display = 'none';
    }

    async function saveNote() {
        const customerId = document.getElementById('noteCustomerId').value;
        const note = document.getElementById('noteText').value.trim();

        if (note.length > 500) {
            showNotification('Note is too long (maximum 500 characters)', 'error');
            return;
        }

        try {
            const response = await fetch('api/bulk-actions.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=add_note&customer_id=${customerId}&note=${encodeURIComponent(note)}&csrf_token=${csrfToken}`
            });

            const result = await response.json();
            if (result.success) {
                showNotification('Note saved successfully', 'success');
                closeNoteModal();
                refreshQueue();
            } else {
                showNotification('Failed to save note: ' + result.message, 'error');
            }
        } catch (error) {
            showNotification('Network error while saving note', 'error');
        }
    }

    async function callNext() {
        const nextCustomer = currentQueue.find(c => c.status === 'waiting');
        if (!nextCustomer) {
            showNotification('No customers waiting to be served', 'error');
            return;
        }

        if (confirm(`Call ${nextCustomer.name} to be served?`)) {
            await serveCustomer(nextCustomer.id, nextCustomer.name);
        }
    }

    async function clearCompleted() {
        const completedCustomers = currentQueue.filter(c => c.status === 'completed' || c.status === 'no_show');
        if (completedCustomers.length === 0) {
            showNotification('No completed customers to clear', 'error');
            return;
        }

        if (!confirm(`Remove all ${completedCustomers.length} completed customers from the queue?`)) return;

        try {
            let successCount = 0;
            for (const customer of completedCustomers) {
                const response = await fetch('api/remove-customer.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `id=${customer.id}`
                });

                if (response.ok) successCount++;
            }

            showNotification(`Cleared ${successCount} completed customers`, 'success');
            refreshQueue();
        } catch (error) {
            showNotification('Error clearing completed customers', 'error');
        }
    }

    async function clearAll() {
        if (currentQueue.length === 0) {
            showNotification('Queue is already empty', 'error');
            return;
        }

        if (!confirm(`DANGER: Clear the entire queue? This will remove ALL ${currentQueue.length} customers and cannot be undone!`)) return;

        try {
            let successCount = 0;
            for (const customer of currentQueue) {
                const response = await fetch('api/remove-customer.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `id=${customer.id}`
                });

                if (response.ok) successCount++;
            }

            showNotification(`Queue cleared completely (${successCount} customers removed)`, 'success');
            clearSelection();
            refreshQueue();
        } catch (error) {
            showNotification('Error clearing queue', 'error');
        }
    }

    function showNotification(message, type) {
        const notification = document.getElementById('notification');

        // Add helpful context to common errors
        let displayMessage = message;
        if (message.includes('Network error') || message.includes('Failed to fetch')) {
            displayMessage = '⚠️ Connection Issue: Please check your internet connection and try again.';
            type = 'error';
        } else if (message.includes('Session') || message.includes('timeout')) {
            displayMessage = '🔒 Session Expired: Please log in again to continue.';
            type = 'error';
            setTimeout(() => window.location.href = 'login.php', 3000);
        } else if (type === 'success') {
            displayMessage = '✅ ' + message;
        } else if (type === 'error') {
            displayMessage = '❌ ' + message;
        }

        notification.textContent = displayMessage;
        notification.className = 'notification ' + type;
        notification.style.display = 'block';

        // Auto-dismiss success messages after 5 seconds
        if (type === 'success') {
            setTimeout(() => {
                notification.style.display = 'none';
            }, 5000);
        } else {
            // Error messages stay visible longer (10 seconds)
            setTimeout(() => {
                notification.style.display = 'none';
            }, 10000);
        }
    }

    // Event listeners
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchCustomers();
        }
    });

    window.addEventListener('click', function(event) {
        const modal = document.getElementById('noteModal');
        if (event.target === modal) {
            closeNoteModal();
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ignore if typing in input field or modal is open
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' ||
            document.getElementById('noteModal').style.display === 'block') {
            return;
        }

        // Handle keyboard shortcuts
        switch(e.key.toLowerCase()) {
            case 'n': // Call Next
                e.preventDefault();
                callNext();
                break;
            case ' ': // Space bar
                e.preventDefault();
                callNext();
                break;
            case 'r': // Refresh
                e.preventDefault();
                refreshQueue();
                break;
            case 'c': // Clear completed
                e.preventDefault();
                clearCompleted();
                break;
            case 'p': // Pause/Resume queue
                e.preventDefault();
                toggleQueuePause();
                break;
            case '/': // Focus search
                e.preventDefault();
                document.getElementById('searchInput').focus();
                break;
            case '?': // Show keyboard shortcuts
                e.preventDefault();
                showKeyboardShortcuts();
                break;
            case 'escape': // Close modals
                closeNoteModal();
                break;
        }
    });

    function showKeyboardShortcuts() {
        const shortcuts = `
Keyboard Shortcuts:
━━━━━━━━━━━━━━━━━━━━━━━━━
N or SPACE  →  Call Next Customer
R           →  Refresh Queue
C           →  Clear Completed
P           →  Pause/Resume Queue
/           →  Focus Search Box
?           →  Show This Help
ESC         →  Close Modals
        `;
        alert(shortcuts);
    }

    // Initialize
    refreshQueue();
    // Auto-refresh is DISABLED

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            refreshQueue();
        }
    });
</script>
</body>
</html>
