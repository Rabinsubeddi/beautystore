<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure cart exists
if (!isset($_SESSION['cart'])) {
    // format: [ product_id => quantity ]
    $_SESSION['cart'] = [];
}

// 🔹 Handle "Remove from cart" (remove entire product)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {
    $removeId = (int)$_POST['remove_id'];

    if ($removeId > 0 && isset($_SESSION['cart'][$removeId])) {
        unset($_SESSION['cart'][$removeId]);
    }

    // Redirect to avoid resubmission
    header("Location: cart.php");
    exit;
}

// 🔹 Handle "Update quantity"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $updateId = (int)$_POST['update_id'];
    $newQty   = isset($_POST['new_qty']) ? (int)$_POST['new_qty'] : 0;

    if ($updateId > 0) {
        if ($newQty > 0) {
            // Set the new quantity
            $_SESSION['cart'][$updateId] = $newQty;
        } else {
            // If quantity is 0 or negative, remove the product from cart
            unset($_SESSION['cart'][$updateId]);
        }
    }

    header("Location: cart.php");
    exit;
}

require_once __DIR__ . '/includes/header.php';

$cart = $_SESSION['cart'];
?>

<h1 class="page-heading">Your Cart</h1>

<?php
// If cart is empty
if (empty($cart)) {
    ?>
    <p class="page-subheading">Your cart is currently empty.</p>
    <a href="index.php" class="cart-btn-continue">Continue Shopping</a>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// If cart has items, get product details from DB
$productIds = array_keys($cart);
$productIds = array_map('intval', $productIds);
$idList     = implode(',', $productIds);

$sql = "
    SELECT id, name, price, image 
    FROM products 
    WHERE id IN ($idList)
";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    echo "<p>Products not found in database.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$total = 0;
?>

<table class="cart-table">
    <thead>
        <tr>
            <th>Product</th>
            <th>Image</th>
            <th>Price (Rs.)</th>
            <th>Quantity</th>
            <th>Subtotal (Rs.)</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
        <?php
            $pid      = $row['id'];
            $qty      = $cart[$pid];
            $price    = $row['price'];
            $subtotal = $price * $qty;
            $total   += $subtotal;
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td>
                <img
                    src="images/<?php echo htmlspecialchars($row['image']); ?>"
                    alt="<?php echo htmlspecialchars($row['name']); ?>"
                    style="width:60px; height:60px; object-fit:cover; border-radius:4px;"
                >
            </td>
            <td><?php echo number_format($price, 2); ?></td>

            <!-- Quantity with update form -->
            <td>
                <form action="cart.php" method="post" class="cart-qty-form">
                    <input type="hidden" name="update_id" value="<?php echo (int)$pid; ?>">
                    <input
                        type="number"
                        name="new_qty"
                        value="<?php echo (int)$qty; ?>"
                        min="1"
                        class="cart-qty-input"
                    >
                    <button type="submit" class="cart-update-btn">Update</button>
                </form>
            </td>

            <td><?php echo number_format($subtotal, 2); ?></td>

            <!-- Remove full product -->
            <td>
                <form action="cart.php" method="post" style="margin:0;">
                    <input type="hidden" name="remove_id" value="<?php echo (int)$pid; ?>">
                    <button type="submit" class="cart-remove-btn">Remove</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<div class="cart-summary">
    <div class="cart-summary-total">
        Total: <span>Rs. <?php echo number_format($total, 2); ?></span>
    </div>
    <div class="cart-summary-actions">
        <a href="index.php" class="cart-btn-continue">Continue Shopping</a>
        <a href="checkout.php" class="cart-btn-checkout">Proceed to Checkout</a>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
