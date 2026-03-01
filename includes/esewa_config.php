<?php
// eSewa UAT (sandbox) constants for EPAY V2

// Payment form URL (sandbox)
define('ESEWA_FORM_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');

// Status check URL (we're not using it yet, but you can later if you want)
define('ESEWA_STATUS_URL', 'https://rc.esewa.com.np/api/epay/transaction/status/');

// UAT merchant/product code + secret (demo credentials)
define('ESEWA_PRODUCT_CODE', 'EPAYTEST');
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q'); // HMAC-SHA256 secret key

// Base URL of THIS project (IMPORTANT: path changed from nhnb to beauty_store)
define('APP_BASE_URL', 'http://localhost/beauty_store');
