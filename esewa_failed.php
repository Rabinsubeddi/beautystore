<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pending = $_SESSION['pending_order'] ?? null;

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-heading">Payment Failed</h1>

<div class="checkout-success">
    <h2>Oops, your eSewa payment was cancelled or failed.</h2>
    <p>No money was charged. You can try again or choose Cash on Delivery.</p>

    <?php if ($pending): ?>
        <p class="checkout-summary-total" style="margin-top:8px;">
            Pending amount: <strong>Rs. <?php echo number_format($pending['total'], 2); ?></strong>
        </p>
    <?php endif; ?>

    <div style="margin-top:10px;">
        <a href="checkout.php" class="cart-btn-checkout">Back to Checkout</a>
        <a href="cart.php" class="cart-btn-continue" style="margin-left:6px;">View Cart</a>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
