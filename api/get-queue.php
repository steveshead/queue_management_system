<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $queueManager = new QueueManager();
    $queue = $queueManager->getQueue();

    // Sort by position to ensure proper order
    usort($queue, function($a, $b) {
        return $a['position'] - $b['position'];
    });

    echo json_encode([
        'success' => true,
        'queue' => $queue,
        'count' => count($queue),
        'timestamp' => time(),
        'server_time' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    error_log("Get Queue API Error: " . $e->getMessage());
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