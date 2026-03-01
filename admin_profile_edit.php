<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

$adminId = $_SESSION['user_id'] ?? 0;

$errors = [];

// Fetch current data
$stmt = $conn->prepare("
    SELECT id, name, email 
    FROM users 
    WHERE id = ? AND role = 'admin'
    LIMIT 1
");
$stmt->bind_param("i", $adminId);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

if (!$admin) {
    echo "<p>Admin not found.</p>";
    require_once __DIR__ . '/includes/admin_footer.php';
    exit;
}

// Default values for form
$name  = $admin['name'];
$email = $admin['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($name === '') {
        $errors[] = "Name cannot be empty.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email.";
    }

    if (empty($errors)) {
        if ($password !== '') {
            // Update with new password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("
                UPDATE users 
                SET name = ?, email = ?, password = ?
                WHERE id = ? AND role = 'admin'
            ");
            $stmt->bind_param("sssi", $name, $email, $hashed, $adminId);
        } else {
            // Update without changing password
            $stmt = $conn->prepare("
                UPDATE users 
                SET name = ?, email = ?
                WHERE id = ? AND role = 'admin'
            ");
            $stmt->bind_param("ssi", $name, $email, $adminId);
        }

        if ($stmt->execute()) {
            $stmt->close();
            $_SESSION['user_name'] = $name;
            $_SESSION['flash_message'] = "Admin profile updated successfully.";
            header("Location: admin_profile.php");
            exit;
        } else {
            $errors[] = "Failed to update profile. Please try again.";
            $stmt->close();
        }
    }
}
?>

<h1 class="page-heading">Edit Admin Profile</h1>

<div class="admin-panel">
    <?php if (!empty($errors)): ?>
        <div class="auth-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="admin_profile_edit.php" method="post" class="auth-form">
        <div class="auth-field">
            <label class="auth-label">Name</label>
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
            <label class="auth-label">
                New Password
                <span class="admin-muted">(leave blank to keep current password)</span>
            </label>
            <input
                type="password"
                name="password"
                class="auth-input"
                placeholder="Enter new password"
            >
        </div>

        <div style="margin-top:10px;">
            <button type="submit" class="auth-btn">Save Changes</button>
            <a href="admin_profile.php" class="admin-link-button secondary" style="margin-left:6px;">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
