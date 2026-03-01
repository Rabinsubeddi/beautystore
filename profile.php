<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Must be logged in
if (empty($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = "Please log in to view your profile.";
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

// ----------------- HANDLE PROFILE UPDATE -----------------
$updateErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '') {
        $updateErrors[] = "Name is required.";
    }
    if ($email === '') {
        $updateErrors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $updateErrors[] = "Invalid email format.";
    }

    if (empty($updateErrors)) {
        $stmtUpdate = $conn->prepare("
            UPDATE users
            SET name = ?, email = ?, phone = ?, address = ?
            WHERE id = ?
        ");
        $stmtUpdate->bind_param("ssssi", $name, $email, $phone, $address, $userId);

        if ($stmtUpdate->execute()) {
            $_SESSION['user_name'] = $name; // update header welcome name
            $_SESSION['flash_message'] = "Profile updated successfully.";
            $stmtUpdate->close();
            header("Location: profile.php");
            exit;
        } else {
            $updateErrors[] = "Could not update profile. Please try again.";
            $stmtUpdate->close();
        }
    }
}

// ----------------- FETCH USER INFO -----------------
$stmtUser = $conn->prepare("SELECT name, email, phone, address FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $userId);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$user) {
    $_SESSION['flash_message'] = "User not found.";
    header("Location: index.php");
    exit;
}

// ----------------- FETCH USER ORDERS -----------------
$stmtOrders = $conn->prepare("
    SELECT id, total_amount, payment_method, payment_status, order_status, created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmtOrders->bind_param("i", $userId);
$stmtOrders->execute();
$ordersResult = $stmtOrders->get_result();
$orders = [];
while ($row = $ordersResult->fetch_assoc()) {
    $orders[] = $row;
}
$stmtOrders->close();

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-heading">My Account</h1>

<div class="profile-page">

    <!-- LEFT: Editable Profile info -->
    <div class="profile-card">
        <h2 class="profile-title">Profile Details</h2>

        <?php if (!empty($updateErrors)): ?>
            <div class="auth-error">
                <ul>
                    <?php foreach ($updateErrors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="profile.php" method="post" class="profile-form">
            <input type="hidden" name="action" value="update_profile">

            <div class="auth-field">
                <label class="auth-label">Full Name</label>
                <input
                    type="text"
                    name="name"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($user['name']); ?>"
                    required
                >
            </div>

            <div class="auth-field">
                <label class="auth-label">Email</label>
                <input
                    type="email"
                    name="email"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($user['email']); ?>"
                    required
                >
            </div>

            <div class="auth-field">
                <label class="auth-label">Phone</label>
                <input
                    type="text"
                    name="phone"
                    class="auth-input"
                    value="<?php echo htmlspecialchars($user['phone']); ?>"
                >
            </div>

            <div class="auth-field">
                <label class="auth-label">Address</label>
                <textarea
                    name="address"
                    class="auth-input"
                    rows="3"
                ><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>

            <button type="submit" class="auth-btn profile-save-btn">
                Save Changes
            </button>
        </form>
    </div>

    <!-- RIGHT: Orders list -->
    <div class="profile-card profile-orders-card">
        <h2 class="profile-title">My Orders</h2>

        <?php if (empty($orders)): ?>
            <p class="profile-no-orders">You have not placed any orders yet.</p>
        <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Payment</th>
                        <th>Payment Status</th>
                        <th>Order Status</th>
                        <th>Total (Rs.)</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo (int)$order['id']; ?></td>
                            <td>
                                <?php
                                    $dt = strtotime($order['created_at']);
                                    echo date('Y-m-d H:i', $dt);
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
                            <td><?php echo htmlspecialchars($order['payment_status']); ?></td>
                            <td><?php echo htmlspecialchars($order['order_status']); ?></td>
                            <td><?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <a
                                    href="order_detail.php?id=<?php echo (int)$order['id']; ?>"
                                    class="order-view-btn"
                                >
                                    View details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
