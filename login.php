<?php
session_start();

// If already logged in, redirect to admin panel
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
    } else {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id, username, password_hash, full_name FROM admin_users WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Login successful
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['full_name'];

                // Update last login
                $stmt = $db->prepare("UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$admin['id']]);

                header('Location: admin.php');
                exit;
            } else {
                $error_message = 'Invalid username or password.';
            }
        } catch (Exception $e) {
            $error_message = 'Login system error. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="login-page">
<div class="login-container">
    <div class="logo">
        <h1>🔒 Admin Login</h1>
        <p>Queue Management System</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="username" class="text-white">Username</label>
            <input type="text" id="username" name="username" required
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                   placeholder="Enter your username">
        </div>

        <div class="form-group">
            <label for="password" class="text-white">Password</label>
            <input type="password" id="password" name="password" required
                   placeholder="Enter your password">
        </div>

        <button type="submit" class="btn">Login to Admin Panel</button>
    </form>

    <div class="info-box">
        <strong>Default Login:</strong><br>
        Username: <code>admin</code><br>
        Password: <code>admin123</code>
    </div>

    <div class="security-note">
        <strong>Security Note:</strong> Change the default password after first login!
    </div>

    <div class="back-link">
        <a href="index.php" class="text-white">← Back to Customer Registration</a>
    </div>
</div>

<script>
    // Focus on username field when page loads
    document.getElementById('username').focus();

    // Handle form submission
    document.querySelector('form').addEventListener('submit', function(e) {
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        if (!username || !password) {
            e.preventDefault();
            alert('Please enter both username and password.');
            return;
        }

        // Disable submit button to prevent double submission
        const submitBtn = document.querySelector('.btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Logging in...';
    });
</script>
</body>
</html>