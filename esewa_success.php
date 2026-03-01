<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// pending_order was set in checkout.php before redirecting to eSewa
$pending = $_SESSION['pending_order'] ?? null;

// You can also read GET params from eSewa here if needed, e.g.
// $refId = $_GET['refId'] ?? null;
// $amount = $_GET['amt'] ?? null;
// $transactionUuidFromEsewa = $_GET['transaction_uuid'] ?? null;

if (!$pending) {
    $_SESSION['flash_message'] = "No pending eSewa order found.";
    header("Location: index.php");
    exit;
}

// ------- Extract data from pending order -------
$userId          = $pending['user_id'];
$name            = $pending['name'];
$email           = $pending['email'];
$phone           = $pending['phone'];
$address         = $pending['address'];
$items           = $pending['items'];
$total           = $pending['total'];
$transactionUuid = $pending['transaction_uuid'] ?? null;

// ------- Insert into orders + order_items in DB -------
$paymentMethodDb = 'eSewa';
$paymentStatus   = 'Paid';
$orderStatus     = 'Confirmed';

$orderId = null;

// 1) Insert into orders table
$stmtOrder = $conn->prepare("
    INSERT INTO orders
        (user_id, full_name, email, phone, address, total_amount,
         payment_method, payment_status, order_status, transaction_uuid)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmtOrder->bind_param(
    "issssdssss",
    $userId,
    $name,
    $email,
    $phone,
    $address,
    $total,
    $paymentMethodDb,
    $paymentStatus,
    $orderStatus,
    $transactionUuid
);

if ($stmtOrder->execute()) {
    $orderId = $stmtOrder->insert_id;
    $stmtOrder->close();

    // 2) Insert each item into order_items
    $stmtItem = $conn->prepare("
        INSERT INTO order_items
            (order_id, product_id, product_name, quantity, price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $pid   = $item['id'];
        $pname = $item['name'];
        $qty   = $item['qty'];
        $price = $item['price'];
        $sub   = $item['sub'];

        $stmtItem->bind_param(
            "iisidd",
            $orderId,
            $pid,
            $pname,
            $qty,
            $price,
            $sub
        );
        $stmtItem->execute();
    }
    $stmtItem->close();

} else {
    // If saving fails, you can log this or show a message
    $stmtOrder->close();
}

// Clear cart now that payment is successful
$_SESSION['cart'] = [];

// Show success page
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-heading">Payment Successful</h1>

<div class="checkout-success">
    <h2>Thank you, your eSewa payment was successful!</h2>
    <p>Payment method: <strong>eSewa (Sandbox)</strong></p>

    <?php if ($orderId !== null): ?>
        <p style="margin-top:6px; font-size:13px; color:#555;">
            Your Order ID: <strong>#<?php echo (int)$orderId; ?></strong>
        </p>
    <?php endif; ?>

    <div class="checkout-success-details">
        <div>
            <h3>Shipping to</h3>
            <p>
                <?php echo nl2br(htmlspecialchars($name . "\n" . $address)); ?><br>
                <?php if (!empty($phone)): ?>
                    Phone: <?php echo htmlspecialchars($phone); ?><br>
                <?php endif; ?>
                Email: <?php echo htmlspecialchars($email); ?>
            </p>
        </div>

        <div>
            <h3>Order summary</h3>
            <ul class="checkout-summary-list">
                <?php foreach ($items as $item): ?>
                    <li>
                        <?php echo htmlspecialchars($item['name']); ?>
                        (x<?php echo (int)$item['qty']; ?>)
                        - Rs. <?php echo number_format($item['sub'], 2); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="checkout-summary-total">
                Total: <strong>Rs. <?php echo number_format($total, 2); ?></strong>
            </p>
        </div>
    </div>

    <a href="index.php" class="cart-btn-continue" style="margin-top:10px; display:inline-block;">
        Continue Shopping
    </a>
</div>

<?php
// Make sure we don't reuse this pending order again
unset($_SESSION['pending_order']);

require_once __DIR__ . '/includes/footer.php';
?>
