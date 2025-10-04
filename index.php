<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Management System</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="registration-page">
<div class="container">
    <div class="logo">
        <h1>Queue System</h1>
        <p>Join the queue to be served</p>
    </div>

    <div class="success-message" id="successMessage"></div>
    <div class="error-message" id="errorMessage"></div>

    <form id="queueForm">
        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" required placeholder="Enter your full name">
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" placeholder="Optional - for notifications">
        </div>

        <div class="form-group">
            <label for="service_type">Service Type</label>
            <select id="service_type" name="service_type">
                <option value="General Inquiry">General Inquiry</option>
                <option value="Technical Support">Technical Support</option>
                <option value="Sales">Sales</option>
                <option value="Billing">Billing</option>
                <option value="Returns">Returns</option>
                <option value="Other">Other</option>
            </select>
        </div>

        <button type="submit" class="btn" id="submitBtn">Join Queue</button>
    </form>

    <div class="queue-info" id="queueInfo" style="display: none;">
        <div class="queue-number" id="queuePosition"></div>
        <p>Your position in queue</p>
        <p><strong>Estimated wait time: <span id="waitTime"></span> minutes</strong></p>
    </div>

    <div class="links">
        <a href="queue-display.php">View Queue</a>
        <a href="login.php">Staff Login</a>
    </div>
</div>

<script>
    document.getElementById('queueForm').addEventListener('submit', async function(e) {
        e.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        const successMsg = document.getElementById('successMessage');
        const errorMsg = document.getElementById('errorMessage');

        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.textContent = 'Joining Queue...';

        // Hide previous messages
        successMsg.style.display = 'none';
        errorMsg.style.display = 'none';

        const formData = new FormData(this);

        try {
            const response = await fetch('api/add-customer.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                successMsg.textContent = `Welcome ${result.name}! You have been added to the queue.`;
                successMsg.style.display = 'block';

                // Show queue position info
                document.getElementById('queuePosition').textContent = `#${result.position}`;
                document.getElementById('waitTime').textContent = result.estimated_wait;
                document.getElementById('queueInfo').style.display = 'block';

                // Reset form
                this.reset();
                submitBtn.textContent = 'Join Queue Again';
            } else {
                errorMsg.textContent = result.message || 'Failed to join queue. Please try again.';
                errorMsg.style.display = 'block';
                submitBtn.textContent = 'Join Queue';
            }
        } catch (error) {
            errorMsg.textContent = 'Network error. Please check your connection and try again.';
            errorMsg.style.display = 'block';
            submitBtn.textContent = 'Join Queue';
        }

        submitBtn.disabled = false;
    });
</script>
</body>
</html>

<?php
// Include this PHP at the end to handle direct form submissions as fallback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_FILES)) {
    require_once 'config/database.php';

    $queueManager = new QueueManager();
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $service_type = $_POST['service_type'] ?? 'General Inquiry';

    if (!empty($name)) {
        if ($queueManager->addCustomer($name, $phone, $service_type)) {
            $queue = $queueManager->getQueue();
            $position = count($queue);
            $waitTime = $queueManager->getEstimatedWaitTime($position);

            echo "<script>
                document.getElementById('successMessage').textContent = 'Welcome $name! You are #$position in queue.';
                document.getElementById('successMessage').style.display = 'block';
                document.getElementById('queuePosition').textContent = '#$position';
                document.getElementById('waitTime').textContent = '$waitTime';
                document.getElementById('queueInfo').style.display = 'block';
            </script>";
        }
    }
}
?>