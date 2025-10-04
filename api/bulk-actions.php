<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';
require_once '../config/auth.php';

// Require admin authentication
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Validate CSRF token
if (!Auth::validateCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

$action = $_POST['action'] ?? '';
$customerIds = isset($_POST['customer_ids']) ? json_decode($_POST['customer_ids'], true) : [];

try {
    $queueManager = new QueueManager();

    switch ($action) {
        case 'bulk_remove':
            if (empty($customerIds) || !is_array($customerIds)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No customers selected']);
                exit;
            }

            $result = $queueManager->bulkRemoveCustomers($customerIds);
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Successfully removed ' . count($customerIds) . ' customers',
                    'removed_count' => count($customerIds)
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to remove customers']);
            }
            break;

        case 'add_note':
            $customerId = (int)($_POST['customer_id'] ?? 0);
            $note = trim($_POST['note'] ?? '');

            if ($customerId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                exit;
            }

            if (strlen($note) > 500) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Note too long (max 500 characters)']);
                exit;
            }

            // Check if customer exists
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id FROM queue WHERE id = ?");
            $stmt->execute([$customerId]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Customer not found']);
                exit;
            }

            if ($queueManager->addCustomerNote($customerId, $note)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Note added successfully',
                    'customer_id' => $customerId
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to add note - database error']);
            }
            break;

        case 'mark_no_show':
            $customerId = (int)($_POST['customer_id'] ?? 0);

            if ($customerId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid customer ID']);
                exit;
            }

            if ($queueManager->markCustomerNoShow($customerId)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Customer marked as no-show',
                    'customer_id' => $customerId
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to mark customer as no-show']);
            }
            break;

        case 'pause_queue':
            $paused = $_POST['paused'] === 'true';

            if ($queueManager->pauseQueue($paused)) {
                echo json_encode([
                    'success' => true,
                    'message' => $paused ? 'Queue paused' : 'Queue resumed',
                    'paused' => $paused
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update queue status']);
            }
            break;

        case 'search':
            $searchTerm = trim($_POST['search_term'] ?? '');

            if (strlen($searchTerm) < 2) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Search term must be at least 2 characters']);
                exit;
            }

            $results = $queueManager->searchCustomers($searchTerm);
            echo json_encode([
                'success' => true,
                'results' => $results,
                'count' => count($results)
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }

} catch (Exception $e) {
    error_log("Bulk Actions API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
}
?>