<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/admin_check.php';
require_once __DIR__ . '/includes/admin_header.php';

// --------- Helper: load all settings into array ----------
$settings = [];
$res = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Get value with default
function get_setting($settings, $key, $default = '') {
    return isset($settings[$key]) ? $settings[$key] : $default;
}

$errors = [];

// --------- Handle POST (save settings) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read inputs
    $store_name          = trim($_POST['store_name'] ?? '');
    $store_tagline       = trim($_POST['store_tagline'] ?? '');
    $support_email       = trim($_POST['support_email'] ?? '');
    $support_phone       = trim($_POST['support_phone'] ?? '');
    $support_address     = trim($_POST['support_address'] ?? '');
    $home_banner_title   = trim($_POST['home_banner_title'] ?? '');
    $home_banner_subtitle= trim($_POST['home_banner_subtitle'] ?? '');
    $low_stock_threshold = trim($_POST['low_stock_threshold'] ?? '');
    $cod_enabled         = isset($_POST['cod_enabled']) ? '1' : '0';
    $esewa_enabled       = isset($_POST['esewa_enabled']) ? '1' : '0';

    // Basic validation
    if ($store_name === '') {
        $errors[] = "Store name is required.";
    }
    if ($support_email !== '' && !filter_var($support_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Support email is not a valid email address.";
    }
    if ($low_stock_threshold === '' || !ctype_digit($low_stock_threshold)) {
        $errors[] = "Low stock threshold must be a non-negative integer.";
    }

    if (empty($errors)) {
        // Save all settings with INSERT...ON DUPLICATE KEY UPDATE
        $data = [
            'store_name'           => $store_name,
            'store_tagline'        => $store_tagline,
            'support_email'        => $support_email,
            'support_phone'        => $support_phone,
            'support_address'      => $support_address,
            'home_banner_title'    => $home_banner_title,
            'home_banner_subtitle' => $home_banner_subtitle,
            'low_stock_threshold'  => $low_stock_threshold,
            'cod_enabled'          => $cod_enabled,
            'esewa_enabled'        => $esewa_enabled,
        ];

        $stmt = $conn->prepare("
            INSERT INTO settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");

        foreach ($data as $key => $value) {
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }

        $stmt->close();

        $_SESSION['flash_message'] = "Settings updated successfully.";
        header("Location: admin_settings.php");
        exit;
    } else {
        // If there are errors, keep the submitted values in $settings array so the form is filled
        $settings['store_name']           = $store_name;
        $settings['store_tagline']        = $store_tagline;
        $settings['support_email']        = $support_email;
        $settings['support_phone']        = $support_phone;
        $settings['support_address']      = $support_address;
        $settings['home_banner_title']    = $home_banner_title;
        $settings['home_banner_subtitle'] = $home_banner_subtitle;
        $settings['low_stock_threshold']  = $low_stock_threshold;
        $settings['cod_enabled']          = $cod_enabled;
        $settings['esewa_enabled']        = $esewa_enabled;
    }
}

// --------- Values for form (from DB or defaults) ----------
$store_name           = get_setting($settings, 'store_name', 'Beauty Store');
$store_tagline        = get_setting($settings, 'store_tagline', 'Your go-to beauty destination');
$support_email        = get_setting($settings, 'support_email', '');
$support_phone        = get_setting($settings, 'support_phone', '');
$support_address      = get_setting($settings, 'support_address', '');
$home_banner_title    = get_setting($settings, 'home_banner_title', 'Welcome to our Beauty Store');
$home_banner_subtitle = get_setting($settings, 'home_banner_subtitle', 'Discover skincare, makeup, haircare and more.');
$low_stock_threshold  = get_setting($settings, 'low_stock_threshold', '3');
$cod_enabled          = get_setting($settings, 'cod_enabled', '1');
$esewa_enabled        = get_setting($settings, 'esewa_enabled', '1');
?>

<h1 class="page-heading">Store Settings</h1>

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

    <form action="admin_settings.php" method="post" class="auth-form">
        <!-- Store Identity -->
        <h2 class="admin-panel-title">Store Identity</h2>

        <div class="auth-field">
            <label class="auth-label">Store Name</label>
            <input
                type="text"
                name="store_name"
                class="auth-input"
                value="<?php echo htmlspecialchars($store_name); ?>"
                required
            >
        </div>

        <div class="auth-field">
            <label class="auth-label">Store Tagline</label>
            <input
                type="text"
                name="store_tagline"
                class="auth-input"
                value="<?php echo htmlspecialchars($store_tagline); ?>"
            >
        </div>

        <hr style="margin:14px 0;border:none;border-top:1px solid #eee;">

        <!-- Contact Info -->
        <h2 class="admin-panel-title">Contact Information</h2>

        <div class="auth-field">
            <label class="auth-label">Support Email</label>
            <input
                type="email"
                name="support_email"
                class="auth-input"
                value="<?php echo htmlspecialchars($support_email); ?>"
            >
        </div>

        <div class="auth-field">
            <label class="auth-label">Support Phone</label>
            <input
                type="text"
                name="support_phone"
                class="auth-input"
                value="<?php echo htmlspecialchars($support_phone); ?>"
            >
        </div>

        <div class="auth-field">
            <label class="auth-label">Support Address</label>
            <textarea
                name="support_address"
                class="auth-input"
                rows="3"
            ><?php echo htmlspecialchars($support_address); ?></textarea>
        </div>

        <hr style="margin:14px 0;border:none;border-top:1px solid #eee;">

        <!-- Homepage Banner -->
        <h2 class="admin-panel-title">Homepage Banner</h2>

        <div class="auth-field">
            <label class="auth-label">Banner Title</label>
            <input
                type="text"
                name="home_banner_title"
                class="auth-input"
                value="<?php echo htmlspecialchars($home_banner_title); ?>"
            >
        </div>

        <div class="auth-field">
            <label class="auth-label">Banner Subtitle</label>
            <textarea
                name="home_banner_subtitle"
                class="auth-input"
                rows="2"
            ><?php echo htmlspecialchars($home_banner_subtitle); ?></textarea>
        </div>

        <hr style="margin:14px 0;border:none;border-top:1px solid #eee;">

        <!-- Inventory & Payments -->
        <h2 class="admin-panel-title">Inventory & Payments</h2>

        <div class="auth-field">
            <label class="auth-label">Low Stock Threshold</label>
            <input
                type="number"
                name="low_stock_threshold"
                class="auth-input"
                min="0"
                value="<?php echo htmlspecialchars($low_stock_threshold); ?>"
                required
            >
            <small class="admin-muted">
                Products with stock less than or equal to this number will show as "Low" in admin.
            </small>
        </div>

        <div class="auth-field" style="display:flex;flex-wrap:wrap;gap:12px;">
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;">
                <input type="checkbox" name="cod_enabled" value="1"
                    <?php echo ($cod_enabled === '1') ? 'checked' : ''; ?>>
                Cash on Delivery enabled
            </label>

            <label style="display:flex;align-items:center;gap:6px;font-size:13px;">
                <input type="checkbox" name="esewa_enabled" value="1"
                    <?php echo ($esewa_enabled === '1') ? 'checked' : ''; ?>>
                eSewa payment enabled
            </label>
        </div>

        <button type="submit" class="auth-btn" style="margin-top:10px;">
            Save Settings
        </button>
    </form>
</div>

<?php
require_once __DIR__ . '/includes/admin_footer.php';
?>
