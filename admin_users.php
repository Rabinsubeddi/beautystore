<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

// ----- Handle activate / deactivate -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $userId  = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $current = isset($_POST['current_status']) ? (int)$_POST['current_status'] : 1;

    if ($userId > 0 && $action === 'toggle_active') {
        $newStatus = $current ? 0 : 1;

        // Don’t let admin deactivate themselves accidentally (optional)
        if ($userId === ($_SESSION['user_id'] ?? 0)) {
            $_SESSION['flash_message'] = "You cannot change your own status.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->bind_param("ii", $newStatus, $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_message'] = $newStatus ? "User reactivated." : "User deactivated.";
        }

        header("Location: admin_users.php");
        exit;
    }
}

// ----- Fetch all customers (role = 'user') -----
$sql = "
    SELECT 
        u.id,
        u.name,
        u.email,
        u.phone,
        u.address,
        u.role,
        u.is_active,
        (
            SELECT COUNT(*) 
            FROM orders o 
            WHERE o.user_id = u.id
        ) AS order_count
    FROM users u
    WHERE u.role = 'user'
    ORDER BY u.id DESC
";
$result = $conn->query($sql);
$users = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<h1 class="page-heading">User Management</h1>

<?php if (empty($users)): ?>
    <p class="admin-muted">No users found.</p>
<?php else: ?>
    <table class="orders-table admin-users-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name / Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Orders</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?php echo (int)$u['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($u['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($u['email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($u['phone']); ?></td>
                    <td>
                        <span class="admin-user-address">
                            <?php echo nl2br(htmlspecialchars($u['address'])); ?>
                        </span>
                    </td>
                    <td>
                        <?php echo (int)$u['order_count']; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['is_active'] === 1): ?>
                            <span class="admin-badge-success">Active</span>
                        <?php else: ?>
                            <span class="admin-badge-muted">Deactivated</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form action="admin_users.php" method="post" class="inline-form">
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                            <input type="hidden" name="current_status" value="<?php echo (int)$u['is_active']; ?>">
                            <button type="submit"
                                    class="admin-small-btn <?php echo $u['is_active'] ? 'danger' : ''; ?>">
                                <?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
