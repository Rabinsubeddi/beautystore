<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear user-related data
unset($_SESSION['user_id'], $_SESSION['user_name']);

// Optional: also clear cart if you want
// unset($_SESSION['cart']);

$_SESSION['flash_message'] = "You have been logged out.";

header("Location: index.php");
exit;
