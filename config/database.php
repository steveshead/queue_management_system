<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'queue_system');

class Database {
    private static $connection = null;

    public static function getConnection() {
        if (self::$connection === null) {
            try {
                self::$connection = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
            } catch (PDOException $e) {
                die("Database connection failed: " . $e->getMessage());
            }
        }
        return self::$connection;
    }
}

// Queue management functions
class QueueManager {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function addCustomer($name, $phone = '', $service_type = 'General') {
        // Get next position
        $stmt = $this->db->query("SELECT MAX(position) as max_pos FROM queue WHERE status = 'waiting'");
        $result = $stmt->fetch();
        $nextPosition = ($result['max_pos'] ?? 0) + 1;

        // Insert new customer
        $stmt = $this->db->prepare("INSERT INTO queue (name, phone, service_type, position) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$name, $phone, $service_type, $nextPosition]);
    }

    public function getQueue() {
        $stmt = $this->db->query("SELECT * FROM queue WHERE status IN ('waiting', 'serving') ORDER BY position ASC");
        return $stmt->fetchAll();
    }

    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE queue SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function removeCustomer($id) {
        // Remove customer and reorder positions
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT position FROM queue WHERE id = ?");
            $stmt->execute([$id]);
            $customer = $stmt->fetch();

            if ($customer) {
                // Delete customer
                $stmt = $this->db->prepare("DELETE FROM queue WHERE id = ?");
                $stmt->execute([$id]);

                // Reorder positions
                $stmt = $this->db->prepare("UPDATE queue SET position = position - 1 WHERE position > ? AND status = 'waiting'");
                $stmt->execute([$customer['position']]);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function getEstimatedWaitTime($position) {
        $stmt = $this->db->query("SELECT setting_value FROM settings WHERE setting_name = 'estimated_time_per_customer'");
        $result = $stmt->fetch();
        $timePerCustomer = $result['setting_value'] ?? 15;

        return ($position - 1) * (int)$timePerCustomer;
    }

    public function getSetting($settingName, $defaultValue = null) {
        $stmt = $this->db->prepare("SELECT setting_value FROM settings WHERE setting_name = ?");
        $stmt->execute([$settingName]);
        $result = $stmt->fetch();

        return $result ? $result['setting_value'] : $defaultValue;
    }

    public function updateSetting($settingName, $settingValue) {
        $stmt = $this->db->prepare("INSERT INTO settings (setting_name, setting_value) VALUES (?, ?) 
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        return $stmt->execute([$settingName, $settingValue]);
    }

    public function addCustomerNote($customerId, $note) {
        try {
            $stmt = $this->db->prepare("UPDATE queue SET notes = ? WHERE id = ?");
            return $stmt->execute([$note, $customerId]);
        } catch (Exception $e) {
            error_log("Add customer note error: " . $e->getMessage());
            return false;
        }
    }

    public function updateCustomerServiceTime($customerId, $startTime = null, $endTime = null) {
        if ($startTime) {
            $stmt = $this->db->prepare("UPDATE queue SET service_start_time = ? WHERE id = ?");
            $stmt->execute([$startTime, $customerId]);
        }
        if ($endTime) {
            $stmt = $this->db->prepare("UPDATE queue SET service_end_time = ? WHERE id = ?");
            $stmt->execute([$endTime, $customerId]);
        }
        return true;
    }

    public function markCustomerNoShow($customerId) {
        $stmt = $this->db->prepare("UPDATE queue SET status = 'no_show' WHERE id = ?");
        return $stmt->execute([$customerId]);
    }

    public function pauseQueue($paused = true) {
        $status = $paused ? 'paused' : 'active';
        return $this->updateSetting('queue_status', $status);
    }

    public function isQueuePaused() {
        $status = $this->getSetting('queue_status', 'active');
        return $status === 'paused';
    }

    public function searchCustomers($searchTerm) {
        $searchTerm = '%' . $searchTerm . '%';
        $stmt = $this->db->prepare("SELECT * FROM queue WHERE (name LIKE ? OR phone LIKE ?) AND status IN ('waiting', 'serving') ORDER BY position ASC");
        $stmt->execute([$searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }

    public function bulkRemoveCustomers($customerIds) {
        if (empty($customerIds)) return false;

        $this->db->beginTransaction();
        try {
            $placeholders = str_repeat('?,', count($customerIds) - 1) . '?';
            $stmt = $this->db->prepare("DELETE FROM queue WHERE id IN ($placeholders)");
            $stmt->execute($customerIds);

            // Reorder positions
            $this->reorderPositions();

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function reorderPositions() {
        $stmt = $this->db->query("SELECT id FROM queue WHERE status = 'waiting' ORDER BY position ASC");
        $customers = $stmt->fetchAll();

        $position = 1;
        foreach ($customers as $customer) {
            $updateStmt = $this->db->prepare("UPDATE queue SET position = ? WHERE id = ?");
            $updateStmt->execute([$position, $customer['id']]);
            $position++;
        }
    }
}
?>