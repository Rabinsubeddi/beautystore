<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

// Logged-in admin ID
$adminId = $_SESSION['user_id'] ?? 0;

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
?>

<h1 class="page-heading">Admin Profile</h1>

<div class="admin-panel admin-profile-card">
    <div class="admin-profile-header">
        <div class="admin-profile-avatar">
            <!-- simple circle avatar with initials -->
            <span>
                <?php
                    $name = $admin['name'] ?? 'Admin';
                    $parts = preg_split('/\s+/', trim($name));
                    $initials = '';
                    if (!empty($parts[0])) $initials .= mb_substr($parts[0], 0, 1);
                    if (!empty($parts[1])) $initials .= mb_substr($parts[1], 0, 1);
                    echo strtoupper($initials ?: 'A');
                ?>
            </span>
        </div>
        <div>
            <div class="admin-profile-name">
                <?php echo htmlspecialchars($admin['name']); ?>
            </div>
            <div class="admin-profile-role">Administrator</div>
        </div>
    </div>

    <div class="admin-profile-body">
        <div class="admin-profile-row">
            <span class="admin-profile-label">Name</span>
            <span class="admin-profile-value">
                <?php echo htmlspecialchars($admin['name']); ?>
            </span>
        </div>

        <div class="admin-profile-row">
            <span class="admin-profile-label">Email</span>
            <span class="admin-profile-value">
                <?php echo htmlspecialchars($admin['email']); ?>
            </span>
        </div>
    </div>

    <div class="admin-profile-actions">
        <a href="admin_profile_edit.php" class="admin-link-button">Edit Profile</a>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
