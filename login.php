<?php 
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } else {
        // Fetch user with role + is_active
        $stmt = $conn->prepare("
            SELECT id, name, password, role, is_active
            FROM users
            WHERE email = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && (int)$user['is_active'] === 0) {
            // User exists but has been deactivated
            $error = "Your account has been deactivated. Please contact support.";
        } elseif ($user && password_verify($password, $user['password'])) {
            // Login success
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role']; // 'user' or 'admin'

            if ($user['role'] === 'admin') {
                // Admin
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['flash_message']   = "Welcome, Admin " . $user['name'] . "!";
                header("Location: admin_dashboard.php"); // admin dashboard
                exit;
            } else {
                // Normal user
                $_SESSION['admin_logged_in'] = false;
                $_SESSION['flash_message']   = "Welcome back, " . $user['name'] . "!";
                header("Location: index.php");
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Login</h1>

        <?php if ($error !== ''): ?>
            <div class="auth-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="post" class="auth-form">
            <div class="auth-field">
                <label class="auth-label">Email</label>
                <input
                    type="email"
                    name="email"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($email); ?>"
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

            <button type="submit" class="auth-btn">Login</button>
        </form>

        <div class="auth-links">
            Don't have an account?
            <a href="register.php">Sign Up</a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
