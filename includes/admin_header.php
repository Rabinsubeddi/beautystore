<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple safety: only allow admin role here
$userRole = $_SESSION['user_role'] ?? 'user';
if ($userRole !== 'admin') {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// Ensure DB connection
if (!isset($conn)) {
    require_once __DIR__ . '/db_connect.php';
}

// ---------- Load store name from settings ----------
$store_name = 'Beauty Store';

if ($conn) {
    $resStore = $conn->query("
        SELECT setting_value 
        FROM settings 
        WHERE setting_key = 'store_name'
        LIMIT 1
    ");
    if ($resStore && $row = $resStore->fetch_assoc()) {
        if (trim($row['setting_value']) !== '') {
            $store_name = $row['setting_value'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($store_name); ?> &mdash; Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="admin-body">
<header class="admin-header">
    <div class="admin-header-left">
        <div class="admin-logo">
            <?php echo htmlspecialchars($store_name); ?> Admin
        </div>
        <nav class="admin-nav">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_orders.php">Orders</a>
            <a href="admin_products.php">Products</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_settings.php">Settings</a>
        </nav>
    </div>
    <div class="admin-header-right">
        <span class="admin-welcome">
            Hello, <?php echo htmlspecialchars($adminName); ?>
        </span>
        <a href="admin_profile.php" class="admin-profile-link">Profile</a>
        <a href="logout.php" class="admin-logout-link">Logout</a>
    </div>
</header>

<?php if (!empty($_SESSION['flash_message'])): ?>
    <div class="flash-message">
        <?php
            echo htmlspecialchars($_SESSION['flash_message']);
            unset($_SESSION['flash_message']);
        ?>
    </div>
<?php endif; ?>

<main class="admin-main">
