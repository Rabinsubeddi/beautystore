<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/esewa_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Must have cart
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['flash_message'] = "Your cart is empty. Add items before checkout.";
    header("Location: cart.php");
    exit;
}

// Must be logged in
if (empty($_SESSION['user_id'])) {
    $_SESSION['flash_message'] = "Please log in to continue to checkout.";
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$cart   = $_SESSION['cart'];

// Fetch user info for prefill
$name = $email = $phone = $address = '';

$stmt = $conn->prepare("SELECT name, email, phone, address FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($res) {
    $name    = $res['name'] ?? '';
    $email   = $res['email'] ?? '';
    $phone   = $res['phone'] ?? '';
    $address = $res['address'] ?? '';
}

// Fetch products in cart
$productIds = array_keys($cart);
$productIds = array_map('intval', $productIds);
$idList     = implode(',', $productIds);

$sql = "
    SELECT id, name, price, image 
    FROM products 
    WHERE id IN ($idList)
";
$result = $conn->query($sql);

$items  = [];
$total  = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $pid   = $row['id'];
        $qty   = $cart[$pid];
        $price = $row['price'];
        $sub   = $price * $qty;

        $items[] = [
            'id'    => $pid,
            'name'  => $row['name'],
            'price' => $price,
            'qty'   => $qty,
            'sub'   => $sub,
            'image' => $row['image'],
        ];

        $total += $sub;
    }
}

// --------- HANDLE FORM SUBMIT ---------
$errors        = [];
$orderPlaced   = false;
$paymentMethod = $_POST['payment_method'] ?? 'cod';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'cod';

    if ($name === '')   $errors[] = "Full name is required.";
    if ($email === '')  $errors[] = "Email is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if ($address === '') $errors[] = "Address is required.";
    if ($paymentMethod !== 'cod' && $paymentMethod !== 'esewa') {
        $errors[] = "Please select a valid payment method.";
    }

    if (empty($errors)) {

        if ($paymentMethod === 'esewa') {
            // ---------- eSewa EPAY V2: sandbox redirect ----------

            // Unique transaction UUID (alphanumeric + hyphen)
            $transactionUuid = 'BS-' . date('Ymd-His') . '-' . mt_rand(1000, 9999);

            // Store pending order in session to show on success page
            $_SESSION['pending_order'] = [
                'user_id'          => $userId,
                'name'             => $name,
                'email'            => $email,
                'phone'            => $phone,
                'address'          => $address,
                'items'            => $items,
                'total'            => $total,
                'transaction_uuid' => $transactionUuid,
                'method'           => 'eSewa',
            ];

            // Amounts (for simplicity no tax/service/delivery)
            $amount              = round($total, 2);
            $tax_amount          = 0;
            $service_charge      = 0;
            $delivery_charge     = 0;
            $total_amount        = $amount + $tax_amount + $service_charge + $delivery_charge;

            // Success / failure URLs
            $successUrl = APP_BASE_URL . '/esewa_success.php';
            $failureUrl = APP_BASE_URL . '/esewa_failed.php';

            // Signed fields and signature (exact as eSewa docs)
            $signed_field_names = 'total_amount,transaction_uuid,product_code';
            $signature_input    = "total_amount={$total_amount},transaction_uuid={$transactionUuid},product_code=" . ESEWA_PRODUCT_CODE;

            // HMAC-SHA256 then base64 encode
            $raw_sig   = hash_hmac('sha256', $signature_input, ESEWA_SECRET_KEY, true);
            $signature = base64_encode($raw_sig);

            require_once __DIR__ . '/includes/header.php';
            ?>
            <h1 class="page-heading">Redirecting to eSewa...</h1>
            <p class="page-subheading">
                Please wait while we take you to the eSewa sandbox to complete your payment.
            </p>

            <form id="esewaForm" action="<?php echo ESEWA_FORM_URL; ?>" method="POST">
                <input type="hidden" name="amount"                  value="<?php echo htmlspecialchars($amount); ?>">
                <input type="hidden" name="tax_amount"              value="<?php echo htmlspecialchars($tax_amount); ?>">
                <input type="hidden" name="total_amount"            value="<?php echo htmlspecialchars($total_amount); ?>">
                <input type="hidden" name="transaction_uuid"        value="<?php echo htmlspecialchars($transactionUuid); ?>">
                <input type="hidden" name="product_code"            value="<?php echo htmlspecialchars(ESEWA_PRODUCT_CODE); ?>">
                <input type="hidden" name="product_service_charge"  value="<?php echo htmlspecialchars($service_charge); ?>">
                <input type="hidden" name="product_delivery_charge" value="<?php echo htmlspecialchars($delivery_charge); ?>">
                <input type="hidden" name="success_url"             value="<?php echo htmlspecialchars($successUrl); ?>">
                <input type="hidden" name="failure_url"             value="<?php echo htmlspecialchars($failureUrl); ?>">
                <input type="hidden" name="signed_field_names"      value="<?php echo htmlspecialchars($signed_field_names); ?>">
                <input type="hidden" name="signature"               value="<?php echo htmlspecialchars($signature); ?>">
                <noscript>
                    <button type="submit" class="auth-btn">Pay with eSewa</button>
                </noscript>
            </form>

            <script>
                document.getElementById('esewaForm').submit();
            </script>
            <?php
            require_once __DIR__ . '/includes/footer.php';
            exit;

                } else {
            // ---------- Cash on Delivery ----------
            $paymentMethodDb = 'COD';
            $paymentStatus   = 'Pending';   // since user will pay on delivery
            $orderStatus     = 'Pending';   // you can change later to Confirmed/Shipped

            // 1) Insert into orders table
            $transactionUuid = null; // no transaction ID for COD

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

                // 3) Mark order as placed for UI + clear cart
                $orderPlaced = true;

                $_SESSION['last_cod_order'] = [
                    'order_id' => $orderId,
                    'user_id'  => $userId,
                    'name'     => $name,
                    'email'    => $email,
                    'phone'    => $phone,
                    'address'  => $address,
                    'items'    => $items,
                    'total'    => $total,
                    'method'   => 'COD',
                ];

                $_SESSION['cart'] = []; // clear cart
            } else {
                $stmtOrder->close();
                $errors[] = "Could not save your order. Please try again.";
            }
        }

    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-heading">Checkout</h1>

<?php if ($orderPlaced): ?>

    <div class="checkout-success">
        <h2>Thank you, your order has been placed!</h2>
        <p>Payment method: <strong>Cash on Delivery</strong></p>

        <div class="checkout-success-details">
            <div>
                <h3>Shipping to</h3>
                <p>
                    <?php echo nl2br(htmlspecialchars($name . "\n" . $address)); ?><br>
                    <?php if ($phone !== ''): ?>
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

<?php else: ?>

    <div class="checkout-page">
        <div class="checkout-layout">

            <!-- LEFT: shipping / contact form -->
            <div class="checkout-card">
                <h2 class="checkout-title">Shipping Details</h2>

                <?php if (!empty($errors)): ?>
                    <div class="auth-error">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="checkout.php" method="post" class="checkout-form">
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
                        <label class="auth-label">Address</label>
                        <textarea
                            name="address"
                            class="auth-input"
                            rows="3"
                            required
                        ><?php echo htmlspecialchars($address); ?></textarea>
                    </div>

                    <!-- Payment method -->
                    <div class="checkout-payment-box">
                        <div class="checkout-payment-title">Payment Method</div>
                        <div class="checkout-payment-options">
                            <label>
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="cod"
                                    <?php echo ($paymentMethod === 'cod') ? 'checked' : ''; ?>
                                >
                                Cash on Delivery
                            </label>
                            <label>
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="esewa"
                                    <?php echo ($paymentMethod === 'esewa') ? 'checked' : ''; ?>
                                >
                                eSewa (Sandbox)
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="auth-btn">
                        Place Order
                    </button>
                </form>
            </div>

            <!-- RIGHT: order summary -->
            <div class="checkout-card checkout-summary-card">
                <h2 class="checkout-title">Order Summary</h2>

                <ul class="checkout-summary-list">
                    <?php foreach ($items as $item): ?>
                        <li>
                            <div class="checkout-summary-item">
                                <div class="checkout-summary-item-info">
                                    <span class="checkout-item-name">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </span>
                                    <span class="checkout-item-meta">
                                        Qty: <?php echo (int)$item['qty']; ?>
                                    </span>
                                </div>
                                <div class="checkout-summary-item-price">
                                    Rs. <?php echo number_format($item['sub'], 2); ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="checkout-summary-total">
                    Total: <strong>Rs. <?php echo number_format($total, 2); ?></strong>
                </p>

                <p class="checkout-note">
                    * eSewa integration is using sandbox (test) mode for your college project.
                </p>
            </div>

        </div>
    </div>

<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
