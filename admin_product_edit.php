<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    $_SESSION['flash_message'] = "Invalid product.";
    header("Location: admin_products.php");
    exit;
}

// Fetch categories
$categories = [];
$resCat = $conn->query("SELECT id, name FROM categories ORDER BY name");
if ($resCat && $resCat->num_rows > 0) {
    while ($c = $resCat->fetch_assoc()) {
        $categories[] = $c;
    }
}

// Fetch product
$stmt = $conn->prepare("
    SELECT id, name, brand, category_id, price, stock, image,
           skin_type, shade, size_ml, how_to_use, is_active
    FROM products
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $productId);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$r) {
    $_SESSION['flash_message'] = "Product not found.";
    header("Location: admin_products.php");
    exit;
}

$errors = [];

$name        = $r['name'];
$brand       = $r['brand'];
$category_id = $r['category_id'];
$price       = $r['price'];
$stock       = $r['stock'];
$image       = $r['image'];
$skin_type   = $r['skin_type'];
$shade       = $r['shade'];
$size_ml     = $r['size_ml'];
$how_to_use  = $r['how_to_use'];
$is_active   = $r['is_active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $brand       = trim($_POST['brand'] ?? '');
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $price       = trim($_POST['price'] ?? '');
    $stock       = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $image       = trim($_POST['image'] ?? '');
    $skin_type   = trim($_POST['skin_type'] ?? '');
    $shade       = trim($_POST['shade'] ?? '');
    $size_ml     = trim($_POST['size_ml'] ?? '');
    $how_to_use  = trim($_POST['how_to_use'] ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '') {
        $errors[] = "Product name is required.";
    }
    if ($category_id <= 0) {
        $errors[] = "Category is required.";
    }
    if ($price === '' || !is_numeric($price) || $price <= 0) {
        $errors[] = "Valid price is required.";
    }
    if ($image === '') {
        $errors[] = "Image file name is required.";
    }

    if (empty($errors)) {
        $stmtUp = $conn->prepare("
            UPDATE products
            SET name = ?, brand = ?, category_id = ?, price = ?, stock = ?, image = ?,
                skin_type = ?, shade = ?, size_ml = ?, how_to_use = ?, is_active = ?
            WHERE id = ?
        ");
        $stmtUp->bind_param(
            "ssiidssssiii",
            $name,
            $brand,
            $category_id,
            $price,
            $stock,
            $image,
            $skin_type,
            $shade,
            $size_ml,
            $how_to_use,
            $is_active,
            $productId
        );

        if ($stmtUp->execute()) {
            $stmtUp->close();
            $_SESSION['flash_message'] = "Product updated.";
            header("Location: admin_products.php");
            exit;
        } else {
            $errors[] = "Could not update product. Please try again.";
            $stmtUp->close();
        }
    }
}
?>

<h1 class="page-heading">Edit Product</h1>

<div class="admin-panel">
    <?php if (!empty($errors)): ?>
        <div class="auth-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="admin_product_edit.php?id=<?php echo (int)$productId; ?>" method="post" class="auth-form">
        <div class="auth-field">
            <label class="auth-label">Name</label>
            <input type="text" name="name" class="auth-input"
                   value="<?php echo htmlspecialchars($name); ?>" required>
        </div>

        <div class="auth-field">
            <label class="auth-label">Brand</label>
            <input type="text" name="brand" class="auth-input"
                   value="<?php echo htmlspecialchars($brand); ?>">
        </div>

        <div class="auth-field">
            <label class="auth-label">Category</label>
            <select name="category_id" class="auth-input" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option
                        value="<?php echo (int)$cat['id']; ?>"
                        <?php echo ($category_id == $cat['id']) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="auth-field">
            <label class="auth-label">Price (Rs.)</label>
            <input type="number" step="0.01" name="price" class="auth-input"
                   value="<?php echo htmlspecialchars($price); ?>" required>
        </div>

        <div class="auth-field">
            <label class="auth-label">Stock</label>
            <input type="number" name="stock" min="0" class="auth-input"
                   value="<?php echo (int)$stock; ?>">
        </div>

        <div class="auth-field">
            <label class="auth-label">Image File Name</label>
            <input type="text" name="image" class="auth-input"
                   value="<?php echo htmlspecialchars($image); ?>" required>
        </div>

        <div class="auth-field">
            <label class="auth-label">Skin Type (optional)</label>
            <input type="text" name="skin_type" class="auth-input"
                   value="<?php echo htmlspecialchars($skin_type); ?>">
        </div>

        <div class="auth-field">
            <label class="auth-label">Shade (optional)</label>
            <input type="text" name="shade" class="auth-input"
                   value="<?php echo htmlspecialchars($shade); ?>">
        </div>

        <div class="auth-field">
            <label class="auth-label">Size (e.g. 50ml)</label>
            <input type="text" name="size_ml" class="auth-input"
                   value="<?php echo htmlspecialchars($size_ml); ?>">
        </div>

        <div class="auth-field">
            <label class="auth-label">How to Use (optional)</label>
            <textarea name="how_to_use" class="auth-input" rows="3"><?php
                echo htmlspecialchars($how_to_use);
            ?></textarea>
        </div>

        <div class="auth-field" style="display:flex;align-items:center;gap:6px;">
            <input type="checkbox" name="is_active" id="is_active"
                   <?php echo $is_active ? 'checked' : ''; ?>>
            <label for="is_active" class="auth-label" style="margin:0;">Active</label>
        </div>

        <button type="submit" class="auth-btn">Update Product</button>
        <a href="admin_products.php" class="admin-link-button secondary" style="margin-left:6px;">
            Cancel
        </a>
    </form>
</div>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
