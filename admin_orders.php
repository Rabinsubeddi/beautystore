<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';


// Allowed status options
$orderStatusOptions   = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
$paymentStatusOptions = ['Pending', 'Paid', 'Refunded'];

// Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId        = (int)$_POST['order_id'];
    $newOrderStatus = $_POST['order_status'] ?? '';
    $newPayStatus   = $_POST['payment_status'] ?? '';

    if ($orderId > 0 &&
        in_array($newOrderStatus, $orderStatusOptions, true) &&
        in_array($newPayStatus, $paymentStatusOptions, true)
    ) {
        $stmt = $conn->prepare("
            UPDATE orders
            SET order_status = ?, payment_status = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssi", $newOrderStatus, $newPayStatus, $orderId);
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Order #{$orderId} updated.";
        }
        $stmt->close();
    }
    header("Location: admin_orders.php");
    exit;
}

// Fetch all orders with customer info
$sql = "
    SELECT o.id, o.user_id, o.full_name, o.email, o.total_amount,
           o.payment_method, o.payment_status, o.order_status, o.created_at
    FROM orders o
    ORDER BY o.created_at DESC
";
$result = $conn->query($sql);
$orders = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
require_once __DIR__ . '/includes/admin_header.php';
?>

<h1 class="page-heading">Admin &mdash; Orders</h1>

<?php if (empty($orders)): ?>
    <p>No orders found.</p>
<?php else: ?>
    <table class="orders-table admin-orders-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Payment</th>
                <th>Payment Status</th>
                <th>Order Status</th>
                <th>Total (Rs.)</th>
                <th>Details</th>
                <th>Update</th>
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
                    <td>
                        <?php echo htmlspecialchars($order['full_name']); ?><br>
                        <small><?php echo htmlspecialchars($order['email']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($order['payment_method']); ?></td>

                    <td>
                        <form action="admin_orders.php" method="post" class="admin-order-form">
                            <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">

                            <select name="payment_status" class="admin-select">
                                <?php foreach ($paymentStatusOptions as $opt): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($opt); ?>"
                                        <?php echo ($order['payment_status'] === $opt) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                    </td>

                    <td>
                            <select name="order_status" class="admin-select">
                                <?php foreach ($orderStatusOptions as $opt): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($opt); ?>"
                                        <?php echo ($order['order_status'] === $opt) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                    </td>

                    <td><?php echo number_format($order['total_amount'], 2); ?></td>

                    <td>
                        <a
                            href="order_detail.php?id=<?php echo (int)$order['id']; ?>"
                            class="order-view-btn"
                        >
                            View
                        </a>
                    </td>

                    <td>
                            <button type="submit" class="admin-update-btn">
                                Save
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
