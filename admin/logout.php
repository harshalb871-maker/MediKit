<?php
session_start();

// Log the logout action if admin was logged in
if (isset($_SESSION['admin_id'])) {
    // You can add audit logging here if needed
    $adminId = $_SESSION['admin_id'];
    $adminUsername = $_SESSION['admin_username'] ?? 'Unknown';
    
    // Log to error log for now (you can enhance this with proper audit logging)
    error_log("Admin logout: User ID $adminId ($adminUsername) logged out");
}

// Destroy all session data
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>
