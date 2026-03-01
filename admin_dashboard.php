<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_header.php';

// ---------- OVERVIEW STATS ----------

// Total users (customers) – assuming users table has role column
$totalUsers = 0;
$resUsers = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'user'");
if ($resUsers && $row = $resUsers->fetch_assoc()) {
    $totalUsers = (int)$row['c'];
}

// Total products
$totalProducts = 0;
$resProducts = $conn->query("SELECT COUNT(*) AS c FROM products");
if ($resProducts && $row = $resProducts->fetch_assoc()) {
    $totalProducts = (int)$row['c'];
}

// Total orders
$totalOrders = 0;
$resOrders = $conn->query("SELECT COUNT(*) AS c FROM orders");
if ($resOrders && $row = $resOrders->fetch_assoc()) {
    $totalOrders = (int)$row['c'];
}

// Recent orders (just for dashboard preview)
$recentOrders = [];
$resRecent = $conn->query("
    SELECT id, full_name, total_amount, payment_method, order_status, created_at
    FROM orders
    ORDER BY created_at DESC
    LIMIT 5
");
if ($resRecent && $resRecent->num_rows > 0) {
    while ($r = $resRecent->fetch_assoc()) {
        $recentOrders[] = $r;
    }
}

// NOTE: Low stock alerts - for now just a placeholder UI.
// Later we can query products where stock is low once stock column is defined.
?>

<h1 class="page-heading">Admin Dashboard</h1>

<section class="admin-overview-cards">
    <div class="admin-card">
        <div class="admin-card-label">Total Users</div>
        <div class="admin-card-value"><?php echo $totalUsers; ?></div>
    </div>
    <div class="admin-card">
        <div class="admin-card-label">Total Products</div>
        <div class="admin-card-value"><?php echo $totalProducts; ?></div>
    </div>
    <div class="admin-card">
        <div class="admin-card-label">Total Orders</div>
        <div class="admin-card-value"><?php echo $totalOrders; ?></div>
    </div>
</section>

<section class="admin-grid">
    <!-- Left: Recent Orders -->
    <div class="admin-panel">
        <h2 class="admin-panel-title">Recent Orders</h2>
        <?php if (empty($recentOrders)): ?>
            <p class="admin-muted">No orders yet.</p>
        <?php else: ?>
            <table class="orders-table admin-orders-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Total (Rs.)</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td>#<?php echo (int)$o['id']; ?></td>
                            <td><?php echo htmlspecialchars($o['full_name']); ?></td>
                            <td><?php echo number_format($o['total_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($o['payment_method']); ?></td>
                            <td><?php echo htmlspecialchars($o['order_status']); ?></td>
                            <td>
                                <a
                                    href="order_detail.php?id=<?php echo (int)$o['id']; ?>"
                                    class="order-view-btn"
                                >
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div style="margin-top:10px;">
            <a href="admin_orders.php" class="admin-link-button">View all orders</a>
        </div>
    </div>

    <!-- Right: Quick Management Sections -->
    <div class="admin-panel">
        <h2 class="admin-panel-title">Management</h2>

        <div class="admin-management-grid">

            <!-- Product Management -->
            <div class="admin-management-card">
                <h3>Product Management</h3>
                <p class="admin-muted">
                    List, add, edit, delete products.
                    Manage categories and stock alerts here.
                </p>
                <a href="admin_products.php" class="admin-link-button">
                    Go to Products
                </a>
            </div>

            <!-- User Management -->
            <div class="admin-management-card">
                <h3>User Management</h3>
                <p class="admin-muted">
                    View all customers and deactivate accounts if needed.
                </p>
                <a href="admin_users.php" class="admin-link-button">
                    Go to Users
                </a>
            </div>

            <!-- Stock Alerts / Inventory -->
            <div class="admin-management-card">
                <h3>Stock & Alerts</h3>
                <p class="admin-muted">
                    Adjust stock levels and see low-stock warnings.
                    (We will wire this up after stock column is added.)
                </p>
                <a href="admin_products.php" class="admin-link-button">
                    Manage Stock
                </a>
            </div>

            <!-- Settings & Admin Profile -->
            <div class="admin-management-card">
                <h3>Settings & Admin Profile</h3>
                <p class="admin-muted">
                    Update store settings and your admin account details.
                </p>
                <div class="admin-management-actions">
                    <a href="admin_settings.php" class="admin-link-button secondary">
                        Store Settings
                    </a>
                    <a href="admin_profile.php" class="admin-link-button secondary">
                        Admin Profile
                    </a>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Placeholder low-stock area (UI only for now) -->
<section class="admin-panel">
    <h2 class="admin-panel-title">Low Stock Alerts</h2>
    <p class="admin-muted">
        Products with low stock will be displayed here once stock tracking is implemented.
    </p>
</section>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
