<?php
// Start session before any HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Is user logged in?
$userLoggedIn = isset($_SESSION['user_id']);
$userName     = $userLoggedIn ? ($_SESSION['user_name'] ?? 'User') : null;

// Cart item count
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}

// -------------------------
// Load store name
// -------------------------
$storeName = "Beauty";

if (isset($conn) && $conn instanceof mysqli) {
    $res = $conn->query("
        SELECT setting_value 
        FROM settings 
        WHERE setting_key = 'store_name'
        LIMIT 1
    ");
    if ($res && $row = $res->fetch_assoc()) {
        if (trim($row['setting_value']) !== "") {
            $storeName = $row['setting_value'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($storeName); ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php if (!empty($_SESSION['flash_message'])): ?>
    <div class="toast-notice">
        <?php echo htmlspecialchars($_SESSION['flash_message']); ?>
    </div>
    <script>
        setTimeout(function () {
            var t = document.querySelector('.toast-notice');
            if (t) {
                t.style.opacity = '0';
                t.style.transform = 'translateY(-10px)';
                setTimeout(function () { t.remove(); }, 500);
            }
        }, 2500);
    </script>
<?php unset($_SESSION['flash_message']); endif; ?>

<header class="site-header">

    <!-- Top bar -->
    <div class="top-bar">
        <div class="container top-bar-inner">

            <div class="brand-logo">
                <a href="index.php"><?php echo htmlspecialchars($storeName); ?></a>
            </div>

            <div class="top-bar-right">
                <?php if (!$userLoggedIn): ?>
                    <span class="welcome-text">Welcome</span>
                    <a href="login.php" class="top-link">Login</a>
                    <span>/</span>
                    <a href="register.php" class="top-link">Sign Up</a>
                <?php else: ?>
                    <span class="welcome-text">
                        Welcome, <?php echo htmlspecialchars($userName); ?>
                    </span>
                    <a href="profile.php" class="profile-icon" title="Profile">&#128100;</a>
                    <a href="logout.php" class="logout-link">Logout</a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Main nav bar -->
    <div class="nav-bar">
        <div class="container nav-bar-inner">

            <nav class="category-nav">
                <?php
                if (isset($conn) && $conn instanceof mysqli) {
                    $catResult = $conn->query("SELECT id, name FROM categories ORDER BY id ASC");
                    if ($catResult) {
                        while ($cat = $catResult->fetch_assoc()) {
                            echo '<a href="index.php?category=' . (int)$cat['id'] . '">' .
                                 htmlspecialchars($cat['name']) .
                                 '</a>';
                        }
                    }
                }
                ?>
            </nav>

            <div class="nav-right">
                <form action="index.php" method="get" class="search-form">
                    <input type="text" name="q" placeholder="Search products..."
                           value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    <button type="submit">Search</button>
                </form>

                <a href="cart.php" class="cart-link">
                    <span class="cart-icon">&#128722;</span>
                    <span class="cart-text">Cart</span>
                    <span class="cart-count">(<?php echo (int)$cartCount; ?>)</span>
                </a>
            </div>

        </div>
    </div>
</header>

<main class="site-main">
    <div class="container">
