<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['user_role'] ?? 'user';

if (empty($_SESSION['user_id']) || $role !== 'admin') {
    $_SESSION['flash_message'] = "Please login as admin to access this page.";
    header("Location: login.php");
    exit;
}
