<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo "<p>Invalid product.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = $conn->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result  = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "<p>Product not found.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
?>

<!-- Breadcrumb -->
<div class="product-breadcrumb">
    <a href="index.php">Home</a>
    <span>&gt;</span>
    <a href="index.php?category=<?php echo (int)$product['category_id']; ?>">
        <?php echo htmlspecialchars($product['category_name']); ?>
    </a>
    <span>&gt;</span>
    <span><?php echo htmlspecialchars($product['name']); ?></span>
</div>

<div class="product-detail-page">

    <div class="product-detail-layout">
        <!-- LEFT: image -->
        <div class="product-detail-image-wrap">
            <img
                src="images/<?php echo htmlspecialchars($product['image']); ?>"
                alt="<?php echo htmlspecialchars($product['name']); ?>"
                class="product-detail-image"
            >
        </div>

        <!-- RIGHT: info -->
        <div class="product-detail-info">
            <div class="product-detail-category">
                <?php echo htmlspecialchars($product['category_name']); ?>
            </div>

            <h1 class="product-detail-name">
                <?php echo htmlspecialchars($product['name']); ?>
            </h1>

            <?php if (!empty($product['brand'])): ?>
                <div class="product-detail-brand">
                    by <?php echo htmlspecialchars($product['brand']); ?>
                </div>
            <?php endif; ?>

            <div class="product-detail-price">
                Rs. <?php echo number_format($product['price'], 2); ?>
            </div>

            <div class="product-detail-meta">
                <?php if (!empty($product['skin_type'])): ?>
                    <span class="meta-pill">
                        Skin type: <?php echo htmlspecialchars($product['skin_type']); ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($product['shade'])): ?>
                    <span class="meta-pill">
                        Shade: <?php echo htmlspecialchars($product['shade']); ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($product['size_ml'])): ?>
                    <span class="meta-pill">
                        Size: <?php echo htmlspecialchars($product['size_ml']); ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($product['ingredients'])): ?>
                <div class="product-detail-section">
                    <h3>Ingredients</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['ingredients'])); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($product['how_to_use'])): ?>
                <div class="product-detail-section">
                    <h3>How to use</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['how_to_use'])); ?></p>
                </div>
            <?php endif; ?>

            <!-- Add to cart -->
            <form action="add_to_cart.php" method="post" class="product-detail-cart-form">
                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                <input type="hidden" name="redirect" value="<?php echo 'product_detail.php?id=' . (int)$product['id']; ?>">

                <label class="product-detail-qty-label">
                    Quantity:
                    <input
                        type="number"
                        name="quantity"
                        value="1"
                        min="1"
                        class="product-detail-qty-input"
                    >
                </label>

                <button type="submit" class="btn btn-add product-detail-add-btn">
                    Add to Cart
                </button>
            </form>

        </div> <!-- /.product-detail-info -->
    </div> <!-- /.product-detail-layout -->

</div> <!-- /.product-detail-page -->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
