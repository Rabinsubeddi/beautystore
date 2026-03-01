<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hardcoded admin credentials for demo
$ADMIN_USER = 'admin';
$ADMIN_PASS = 'admin123';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } elseif ($username === $ADMIN_USER && $password === $ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['flash_message']   = "Admin login successful.";
        header('Location: admin_orders.php');
        exit;
    } else {
        $error = "Invalid admin credentials.";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-heading">Admin Login</h1>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Admin Panel</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="admin_login.php" method="post" class="auth-form">
            <div class="auth-field">
                <label class="auth-label">Username</label>
                <input
                    type="text"
                    name="username"
                    class="auth-input"
                    required
                >
            </div>

            <div class="auth-field">
                <label class="auth-label">Password</label>
                <input
                    type="password"
                    name="password"
                    class="auth-input"
                    required
                >
            </div>

            <button type="submit" class="auth-btn">Login as Admin</button>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
