<?php
require_once 'config/database.php';

$customerId = (int)($_GET['id'] ?? 0);
$ticket_number = $_GET['ticket'] ?? '';

if ($customerId <= 0) {
    die('Invalid customer ID');
}

try {
    $queueManager = new QueueManager();
    $db = Database::getConnection();

    $stmt = $db->prepare("SELECT * FROM queue WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        die('Customer not found');
    }

    $storeName = $queueManager->getSetting('store_name', 'Customer Service Center');
    $timePerCustomer = $queueManager->getSetting('estimated_time_per_customer', 15);
    $estimatedWait = ($customer['position'] - 1) * $timePerCustomer;

} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Ticket</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<div class="ticket">
    <div class="store-name">
        <?php echo htmlspecialchars($storeName); ?>
    </div>

    <div class="ticket-number">
        #<?php echo htmlspecialchars($customer['position']); ?>
    </div>

    <div class="customer-info">
        <strong><?php echo htmlspecialchars($customer['name']); ?></strong>
        <?php if ($customer['phone']): ?>
            <br>📞 <?php echo htmlspecialchars($customer['phone']); ?>
        <?php endif; ?>
    </div>

    <div class="service-type">
        <?php echo htmlspecialchars($customer['service_type']); ?>
    </div>

    <div class="wait-info">
        <strong>Estimated Wait Time:</strong><br>
        <?php echo $estimatedWait; ?> minutes

        <?php if ($customer['position'] > 1): ?>
            <br><br>
            <strong>Customers ahead:</strong> <?php echo $customer['position'] - 1; ?>
        <?php endif; ?>
    </div>

    <div class="instructions">
        Please keep this ticket and wait for your number to be called.
        Monitor the display for updates.
    </div>

    <div class="timestamp">
        Issued: <?php echo date('M j, Y g:i A'); ?>
    </div>
</div>

<div class="no-print">
    <button class="btn btn-print" onclick="window.print()">🖨️ Print Ticket</button>
    <button class="btn btn-close" onclick="window.close()">❌ Close</button>
</div>

<script>
    // Auto-print when page loads (optional)
    // window.onload = function() { window.print(); }

    // Close window after printing
    window.addEventListener('afterprint', function() {
        setTimeout(function() {
            window.close();
        }, 1000);
    });
</script>
</body>
</html>