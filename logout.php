<?php
// Logout handler
require_once 'config/auth.php';

// Destroy session and redirect to login
Auth::logout();
?>