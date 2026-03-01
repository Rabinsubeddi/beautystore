<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

// Handle actions: update status, delete, update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($productId > 0) {
        if ($action === 'toggle_status') {
            $current = isset($_POST['current_status']) ? (int)$_POST['current_status'] : 1;
            $new     = $current ? 0 : 1;

            $stmt = $conn->prepare("UPDATE products SET is_active = ? WHERE id = ?");
            $stmt->bind_param("ii", $new, $productId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_message'] = "Product status updated.";

        } elseif ($action === 'delete') {
            // HARD DELETE (for project simplicity)
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_message'] = "Product deleted.";

        } elseif ($action === 'update_stock') {
            $newStock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
            if ($newStock < 0) $newStock = 0;

            $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmt->bind_param("ii", $newStock, $productId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash_message'] = "Stock updated.";
        }
    }

    header("Location: admin_products.php");
    exit;
}

// Fetch all products with category name
$sql = "
    SELECT p.id, p.name, p.price, p.stock, p.is_active, p.brand,
           c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.id DESC
";
$result = $conn->query($sql);
$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<h1 class="page-heading">Product Management</h1>

<div style="margin-bottom:10px;">
    <a href="admin_product_add.php" class="admin-link-button">+ Add New Product</a>
</div>

<?php if (empty($products)): ?>
    <p class="admin-muted">No products found.</p>
<?php else: ?>
    <table class="orders-table admin-products-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name / Brand</th>
                <th>Category</th>
                <th>Price (Rs.)</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
                <th>Stock Control</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>#<?php echo (int)$p['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($p['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($p['brand']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                    <td><?php echo number_format($p['price'], 2); ?></td>
                    <td>
                        <?php echo (int)$p['stock']; ?>
                        <?php if ((int)$p['stock'] <= 3): ?>
                            <span class="admin-badge-warning">Low</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['is_active']): ?>
                            <span class="admin-badge-success">Active</span>
                        <?php else: ?>
                            <span class="admin-badge-muted">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <!-- Edit -->
                        <a
                            href="admin_product_edit.php?id=<?php echo (int)$p['id']; ?>"
                            class="admin-link-button secondary"
                        >
                            Edit
                        </a>

                        <!-- Toggle active/inactive -->
                        <form action="admin_products.php" method="post" class="inline-form">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="current_status" value="<?php echo (int)$p['is_active']; ?>">
                            <button type="submit" class="admin-small-btn">
                                <?php echo $p['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>

                        <!-- Delete -->
                        <form action="admin_products.php" method="post" class="inline-form"
                              onsubmit="return confirm('Delete this product? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <button type="submit" class="admin-small-btn danger">
                                Delete
                            </button>
                        </form>
                    </td>
                    <td>
                        <form action="admin_products.php" method="post" class="inline-form">
                            <input type="hidden" name="action" value="update_stock">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input
                                type="number"
                                name="stock"
                                value="<?php echo (int)$p['stock']; ?>"
                                min="0"
                                class="admin-stock-input"
                            >
                            <button type="submit" class="admin-small-btn">
                                Update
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
