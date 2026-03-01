<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAdmin = !empty($_SESSION['admin_logged_in']);
$userId  = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    $_SESSION['flash_message'] = "Invalid order.";
    header("Location: " . ($isAdmin ? 'admin_orders.php' : 'profile.php'));
    exit;
}

// If neither logged-in user nor admin, block
if (!$isAdmin && $userId <= 0) {
    $_SESSION['flash_message'] = "Please log in to view order details.";
    header("Location: login.php");
    exit;
}

// Fetch order
if ($isAdmin) {
    // Admin can view any order
    $stmtOrder = $conn->prepare("
        SELECT id, user_id, full_name, email, phone, address, total_amount,
               payment_method, payment_status, order_status, transaction_uuid, created_at
        FROM orders
        WHERE id = ?
        LIMIT 1
    ");
    $stmtOrder->bind_param("i", $orderId);
} else {
    // Normal user can only view their own orders
    $stmtOrder = $conn->prepare("
        SELECT id, user_id, full_name, email, phone, address, total_amount,
               payment_method, payment_status, order_status, transaction_uuid, created_at
        FROM orders
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $stmtOrder->bind_param("ii", $orderId, $userId);
}

$stmtOrder->execute();
$order = $stmtOrder->get_result()->fetch_assoc();
$stmtOrder->close();

if (!$order) {
    $_SESSION['flash_message'] = "Order not found.";
    header("Location: " . ($isAdmin ? 'admin_orders.php' : 'profile.php'));
    exit;
}

// Fetch order items
$stmtItems = $conn->prepare("
    SELECT product_id, product_name, quantity, price, subtotal
    FROM order_items
    WHERE order_id = ?
");
$stmtItems->bind_param("i", $orderId);
$stmtItems->execute();
$resItems = $stmtItems->get_result();
$items    = [];
while ($row = $resItems->fetch_assoc()) {
    $items[] = $row;
}
$stmtItems->close();
if ($isAdmin) {
    require_once __DIR__ . '/includes/admin_header.php';
} else {
    require_once __DIR__ . '/includes/header.php';
}

?>

<h1 class="page-heading">
    <?php echo $isAdmin ? 'Admin &mdash; Order Details' : 'Order Details'; ?>
</h1>

<div class="order-detail-page">

    <div class="order-detail-header">
        <div>
            <div class="order-detail-id">
                Order ID: <strong>#<?php echo (int)$order['id']; ?></strong>
            </div>
            <div class="order-detail-date">
                Placed on:
                <?php
                    $dt = strtotime($order['created_at']);
                    echo date('Y-m-d H:i', $dt);
                ?>
            </div>
            <?php if (!empty($order['transaction_uuid']) && $order['payment_method'] === 'eSewa'): ?>
                <div class="order-detail-txn">
                    eSewa Txn UUID:
                    <span><?php echo htmlspecialchars($order['transaction_uuid']); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="order-detail-meta">
            <div class="order-pill">
                Payment: <?php echo htmlspecialchars($order['payment_method']); ?>
            </div>
            <div class="order-pill">
                Payment Status: <?php echo htmlspecialchars($order['payment_status']); ?>
            </div>
            <div class="order-pill">
                Order Status: <?php echo htmlspecialchars($order['order_status']); ?>
            </div>
            <div class="order-total-pill">
                Total: Rs. <?php echo number_format($order['total_amount'], 2); ?>
            </div>
        </div>
    </div>

    <div class="order-detail-layout">

        <!-- Shipping info -->
        <div class="order-detail-card">
            <h2 class="order-detail-title">Shipping Address</h2>
            <p class="order-detail-text">
                <?php echo htmlspecialchars($order['full_name']); ?><br>
                <?php echo nl2br(htmlspecialchars($order['address'])); ?><br>
                <?php if (!empty($order['phone'])): ?>
                    Phone: <?php echo htmlspecialchars($order['phone']); ?><br>
                <?php endif; ?>
                Email: <?php echo htmlspecialchars($order['email']); ?>
            </p>
        </div>

        <!-- Items -->
        <div class="order-detail-card order-detail-items-card">
            <h2 class="order-detail-title">Items in this Order</h2>

            <?php if (empty($items)): ?>
                <p>No items found for this order.</p>
            <?php else: ?>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price (Rs.)</th>
                            <th>Subtotal (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($it['product_name']); ?></td>
                                <td><?php echo (int)$it['quantity']; ?></td>
                                <td><?php echo number_format($it['price'], 2); ?></td>
                                <td><?php echo number_format($it['subtotal'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>

    <a
        href="<?php echo $isAdmin ? 'admin_orders.php' : 'profile.php'; ?>"
        class="cart-btn-continue"
        style="margin-top:10px; display:inline-block;"
    >
        Back to <?php echo $isAdmin ? 'Admin Orders' : 'My Orders'; ?>
    </a>
</div>

<?php
if ($isAdmin) {
    require_once __DIR__ . '/includes/admin_footer.php';
} else {
    require_once __DIR__ . '/includes/footer.php';
}

?>
