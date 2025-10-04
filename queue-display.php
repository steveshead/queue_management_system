<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Display</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="queue-display">
<div class="header">
    <h1>Queue Display</h1>
    <p class="subtitle">Please wait to be called</p>
</div>

<div class="current-serving" id="currentServing" style="display: none;">
    <h2>Now Serving</h2>
    <div class="customer-info" id="servingCustomer"></div>
    <div class="service-type" id="servingService"></div>
</div>

<div class="queue-section">
    <h3>Waiting Queue</h3>
    <div class="loading" id="loading">Loading queue...</div>
    <div class="queue-list" id="queueList" style="display: none;"></div>
    <div class="empty-queue" id="emptyQueue" style="display: none;">
        <h3>No one in queue</h3>
        <p>Queue is currently empty</p>
    </div>
</div>

<div class="status-bar">
    <div class="queue-count" id="queueCount">Queue: 0 people</div>
    <div class="last-updated" id="lastUpdated">Last updated: Never</div>
</div>

<script>
    let updateInterval;

    async function updateQueue() {
        try {
            const response = await fetch('api/get-queue.php');
            const data = await response.json();

            if (data.success) {
                displayQueue(data.queue);
                updateStatusBar(data.queue.length);
            } else {
                console.error('Failed to fetch queue:', data.message);
            }
        } catch (error) {
            console.error('Network error:', error);
        }
    }

    function displayQueue(queue) {
        const loading = document.getElementById('loading');
        const queueList = document.getElementById('queueList');
        const emptyQueue = document.getElementById('emptyQueue');
        const currentServing = document.getElementById('currentServing');

        loading.style.display = 'none';

        // Find currently serving customer
        const servingCustomer = queue.find(customer => customer.status === 'serving');

        if (servingCustomer) {
            document.getElementById('servingCustomer').textContent = servingCustomer.name;
            document.getElementById('servingService').textContent = servingCustomer.service_type;
            currentServing.style.display = 'block';
        } else {
            currentServing.style.display = 'none';
        }

        // Display waiting customers
        const waitingCustomers = queue.filter(customer => customer.status === 'waiting');

        if (waitingCustomers.length === 0) {
            queueList.style.display = 'none';
            emptyQueue.style.display = 'block';
        } else {
            emptyQueue.style.display = 'none';
            queueList.style.display = 'grid';

            queueList.innerHTML = waitingCustomers.map(customer => {
                const waitTime = (customer.position - 1) * 15; // 15 minutes per customer
                return `
                        <div class="queue-item">
                            <div class="position">#${customer.position}</div>
                            <div class="name">${customer.name}</div>
                            <div class="service-type">${customer.service_type}</div>
                            <div class="wait-time">Est. wait: ${waitTime} minutes</div>
                        </div>
                    `;
            }).join('');
        }
    }

    function updateStatusBar(queueCount) {
        const queueCountElement = document.getElementById('queueCount');
        const lastUpdatedElement = document.getElementById('lastUpdated');

        queueCountElement.textContent = `Queue: ${queueCount} people`;
        lastUpdatedElement.textContent = `Last updated: ${new Date().toLocaleTimeString()}`;
    }

    // Initial load
    updateQueue();

    // Update every 5 seconds
    updateInterval = setInterval(updateQueue, 5000);

    // Update when page becomes visible again
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateQueue();
        }
    });
</script>
</body>
</html>