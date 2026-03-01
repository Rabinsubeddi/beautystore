<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors  = [];
$name    = '';
$email   = '';
$phone   = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');

    // Basic validation
    if ($name === '') {
        $errors[] = "Name is required.";
    }
    if ($email === '') {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if ($password === '') {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }
    if ($confirm === '') {
        $errors[] = "Please confirm your password.";
    } elseif ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // Check if email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Email is already registered.";
        }
        $stmt->close();
    }

    // Insert user
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (name, email, password, phone, address)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssss", $name, $email, $hashedPassword, $phone, $address);

        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Account created successfully. Please log in.";
            $stmt->close();
            header("Location: login.php");
            exit;
        } else {
            $errors[] = "Something went wrong. Please try again.";
        }

        $stmt->close();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Create Account</h1>

        <?php if (!empty($errors)): ?>
            <div class="auth-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="register.php" method="post" class="auth-form">
            <div class="auth-field">
                <label class="auth-label">Full Name</label>
                <input
                    type="text"
                    name="name"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($name); ?>"
                    required
                >
            </div>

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
                <label class="auth-label">Phone (optional)</label>
                <input
                    type="text"
                    name="phone"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($phone); ?>"
                >
            </div>

            <div class="auth-field">
                <label class="auth-label">Address (optional)</label>
                <textarea
                    name="address"
                    class="auth-input"
                    rows="2"
                ><?php echo htmlspecialchars($address); ?></textarea>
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

            <div class="auth-field">
                <label class="auth-label">Confirm Password</label>
                <input
                    type="password"
                    name="confirm_password"
                    class="auth-input"
                    required
                >
            </div>

            <button type="submit" class="auth-btn">Sign Up</button>
        </form>

        <div class="auth-links">
            Already have an account?
            <a href="login.php">Login</a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
