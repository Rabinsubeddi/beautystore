<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/header.php';

// Read filters
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search     = isset($_GET['q']) ? trim($_GET['q']) : '';

// Build query
$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
";

$params = [];
$types  = "";

// Filter by category
if ($categoryId > 0) {
    $sql      .= " AND p.category_id = ?";
    $params[] = $categoryId;
    $types   .= "i";
}

// Filter by search keyword
if ($search !== '') {
    $sql      .= " AND (p.name LIKE ? OR p.brand LIKE ?)";
    $like      = '%' . $search . '%';
    $params[]  = $like;
    $params[]  = $like;
    $types    .= "ss";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Heading text
if ($categoryId > 0) {
    // Get category name for heading
    $catName = '';
    $catStmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
    $catStmt->bind_param("i", $categoryId);
    $catStmt->execute();
    $catRes = $catStmt->get_result()->fetch_assoc();
    $catName = $catRes ? $catRes['name'] : '';
    $catStmt->close();

    $heading = $catName !== '' ? $catName . " Products" : "Products";
} else {
    $heading = "All Beauty Products";
}
?>

<h1 class="page-heading"><?php echo htmlspecialchars($heading); ?></h1>

<?php if ($search !== ''): ?>
    <p class="page-subheading">
        Search results for: <strong><?php echo htmlspecialchars($search); ?></strong>
    </p>
<?php else: ?>
    <p class="page-subheading">Browse our latest beauty, skincare, haircare and more.</p>
<?php endif; ?>

<?php if ($result && $result->num_rows > 0): ?>
    <div class="product-grid">
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="product-card">
                <a href="product_detail.php?id=<?php echo (int)$row['id']; ?>">
                    <img
                        src="images/<?php echo htmlspecialchars($row['image']); ?>"
                        alt="<?php echo htmlspecialchars($row['name']); ?>"
                    >
                </a>

                <div class="product-name">
                    <?php echo htmlspecialchars($row['name']); ?>
                </div>

                <div class="product-category">
                    <?php echo htmlspecialchars($row['category_name']); ?>
                </div>

                <div class="product-price">
                    Rs. <?php echo number_format($row['price'], 2); ?>
                </div>

                <div class="product-actions">
                    <a
                        href="product_detail.php?id=<?php echo (int)$row['id']; ?>"
                        class="btn btn-view"
                    >
                        View
                    </a>

                    <form action="add_to_cart.php" method="post" style="margin:0;">
    <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
    <input type="hidden" name="quantity" value="1">
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
    <button type="submit" class="btn btn-add">Add to Cart</button>
</form>

                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <p>No products found.</p>
<?php endif; ?>

<?php
$stmt->close();
require_once __DIR__ . '/includes/footer.php';
?>
