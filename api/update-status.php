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

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// Validate input
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
    exit;
}

if (!in_array($status, ['waiting', 'serving', 'completed'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status. Must be: waiting, serving, or completed']);
    exit;
}

try {
    $queueManager = new QueueManager();
    $db = Database::getConnection();

    // If setting to 'serving', make sure no other customer is currently being served
    if ($status === 'serving') {
        $stmt = $db->query("SELECT COUNT(*) as serving_count FROM queue WHERE status = 'serving' AND id != $id");
        $result = $stmt->fetch();

        if ($result['serving_count'] > 0) {
            // Get the currently serving customer
            $stmt = $db->query("SELECT name FROM queue WHERE status = 'serving' AND id != $id LIMIT 1");
            $serving = $stmt->fetch();

            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Another customer (' . ($serving['name'] ?? 'Unknown') . ') is currently being served. Please complete or remove them first.'
            ]);
            exit;
        }
    }

    // Check if customer exists
    $stmt = $db->prepare("SELECT name FROM queue WHERE id = ?");
    $stmt->execute([$id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
        exit;
    }

    if ($queueManager->updateStatus($id, $status)) {
        echo json_encode([
            'success' => true,
            'message' => 'Status updated successfully',
            'id' => $id,
            'status' => $status,
            'customer_name' => $customer['name']
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update status in database']);
    }

} catch (Exception $e) {
    error_log("Update Status API Error: " . $e->getMessage());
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