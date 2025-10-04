<?php
// Authentication helper functions
class Auth {

    public static function requireAdmin() {
        self::startSession();

        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            header('Location: login.php');
            exit;
        }

        // Optionally refresh session to prevent timeout
        self::refreshSession();
    }

    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    public static function logout() {
        self::startSession();
        session_destroy();
        header('Location: login.php');
        exit;
    }

    public static function getCurrentAdmin() {
        self::startSession();

        if (!self::isLoggedIn()) {
            return null;
        }

        return [
            'id' => $_SESSION['admin_id'] ?? null,
            'username' => $_SESSION['admin_username'] ?? null,
            'name' => $_SESSION['admin_name'] ?? null
        ];
    }

    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Set session timeout to 30 minutes
            ini_set('session.gc_maxlifetime', 1800);
            session_set_cookie_params(1800);
            session_start();

            // Check for session timeout
            if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
                if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
                    // Session expired
                    session_destroy();
                    header('Location: login.php?timeout=1');
                    exit;
                }
                $_SESSION['last_activity'] = time();
            }
        }
    }

    public static function generateCSRFToken() {
        self::startSession();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCSRFToken($token) {
        self::startSession();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function refreshSession() {
        // Regenerate session ID to prevent session fixation
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function createAdminUser($username, $password, $fullName = '') {
        require_once 'database.php';

        if (strlen($username) < 3 || strlen($password) < 6) {
            return ['success' => false, 'message' => 'Username must be at least 3 characters and password at least 6 characters'];
        }

        try {
            $db = Database::getConnection();

            // Check if username already exists
            $stmt = $db->prepare("SELECT id FROM admin_users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username already exists'];
            }

            // Create new admin user
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO admin_users (username, password_hash, full_name) VALUES (?, ?, ?)");

            if ($stmt->execute([$username, $passwordHash, $fullName])) {
                return ['success' => true, 'message' => 'Admin user created successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to create admin user'];
            }

        } catch (Exception $e) {
            error_log("Create admin user error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }

    public static function changePassword($currentPassword, $newPassword) {
        self::startSession();

        if (!self::isLoggedIn()) {
            return ['success' => false, 'message' => 'Not logged in'];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }

        try {
            require_once 'database.php';
            $db = Database::getConnection();

            $adminId = $_SESSION['admin_id'];

            // Verify current password
            $stmt = $db->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $stmt->execute([$adminId]);
            $admin = $stmt->fetch();

            if (!$admin || !password_verify($currentPassword, $admin['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");

            if ($stmt->execute([$newPasswordHash, $adminId])) {
                return ['success' => true, 'message' => 'Password changed successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to update password'];
            }

        } catch (Exception $e) {
            error_log("Change password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
}

// Helper function to generate secure password hash
function generatePasswordHash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Helper function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>