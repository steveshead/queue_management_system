<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$service_type = $_POST['service_type'] ?? 'General Inquiry';

// Validate input
if (empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name is required']);
    exit;
}

if (strlen($name) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name is too long (max 100 characters)']);
    exit;
}

// Sanitize phone number
if (!empty($phone) && strlen($phone) > 20) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Phone number is too long']);
    exit;
}

try {
    $queueManager = new QueueManager();

    // Check if queue is too full
    $currentQueue = $queueManager->getQueue();
    if (count($currentQueue) >= 50) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Queue is currently full. Please try again later.']);
        exit;
    }

    // Add customer to queue
    if ($queueManager->addCustomer($name, $phone, $service_type)) {
        // Get updated queue to find customer's position
        $updatedQueue = $queueManager->getQueue();
        $position = 0;

        // Find the customer's position (look for most recent entry with matching details)
        foreach ($updatedQueue as $customer) {
            if ($customer['name'] === $name &&
                $customer['phone'] === $phone &&
                $customer['service_type'] === $service_type &&
                $customer['status'] === 'waiting') {
                $position = $customer['position'];
                break;
            }
        }

        if ($position === 0) {
            // Fallback: assume they're at the end
            $waitingCustomers = array_filter($updatedQueue, function($c) {
                return $c['status'] === 'waiting';
            });
            $position = count($waitingCustomers);
        }

        $estimatedWait = $queueManager->getEstimatedWaitTime($position);

        echo json_encode([
            'success' => true,
            'message' => 'Successfully added to queue',
            'name' => $name,
            'position' => $position,
            'estimated_wait' => $estimatedWait
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add customer to queue']);
    }

} catch (Exception $e) {
    error_log("Queue API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?>