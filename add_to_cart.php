<?php
require_once __DIR__ . '/includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productId = (int)$_POST['product_id'];
    $qty       = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = []; // [ product_id => quantity ]
    }

    if ($productId > 0 && $qty > 0) {
        if (!isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = 0;
        }
        $_SESSION['cart'][$productId] += $qty;

        // Optional: get product name for nicer message
        $name = '';
        if (isset($conn) && $conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $res  = $stmt->get_result()->fetch_assoc();
            $name = $res ? $res['name'] : '';
            $stmt->close();
        }

        if ($name !== '') {
            $_SESSION['flash_message'] = $name . ' added to cart.';
        } else {
            $_SESSION['flash_message'] = 'Product added to cart.';
        }
    }

    // Where to go back after adding
    $redirect = isset($_POST['redirect']) && $_POST['redirect'] !== ''
        ? $_POST['redirect']
        : 'index.php';

    header("Location: " . $redirect);
    exit;
}

// Fallback
header("Location: index.php");
exit;
