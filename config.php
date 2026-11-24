<?php
/**
 * FindIt - Configuration
 * Edit the database credentials below to match your XAMPP setup.
 */
declare(strict_types=1);

define('APP_NAME', 'FindIt');
define('APP_TAGLINE', 'Lost Something? Find It. Return Something? Make Someone\'s Day.');

// Optional Google Maps JavaScript API key. Leave empty to use the OpenStreetMap/Leaflet fallback.
define('GOOGLE_MAPS_API_KEY', getenv('FINDIT_GOOGLE_MAPS_API_KEY') ?: '');

// Database (XAMPP defaults: user "root", empty password)
define('DB_HOST', getenv('FINDIT_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('FINDIT_DB_NAME') ?: 'findit_db');
define('DB_USER', getenv('FINDIT_DB_USER') ?: 'root');
define('DB_PASS', getenv('FINDIT_DB_PASS') !== false ? getenv('FINDIT_DB_PASS') : '');

// URL path where the project lives (htdocs/FindIt => /FindIt). Use '' if at web root.
define('BASE_URL', getenv('FINDIT_BASE_URL') !== false ? getenv('FINDIT_BASE_URL') : '/FindIt');

// Filesystem paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');

// Upload rules
define('MAX_IMAGE_SIZE', 2 * 1024 * 1024); // 2 MB per image
define('MAX_IMAGES', 4);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);

define('ITEMS_PER_PAGE', 9);
define('DEBUG_MODE', false); // keep false: errors are logged, never shown to visitors

// Gmail SMTP (use a Google App Password, never your normal Gmail password).
define('SMTP_HOST', getenv('FINDIT_SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', (int)(getenv('FINDIT_SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('FINDIT_SMTP_USER') ?: '');
define('SMTP_APP_PASSWORD', getenv('FINDIT_SMTP_APP_PASSWORD') ?: '');
define('SMTP_FROM_NAME', getenv('FINDIT_SMTP_FROM_NAME') ?: APP_NAME);


// Error handling: never leak details to visitors
error_reporting(E_ALL);
ini_set('display_errors', DEBUG_MODE ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Dhaka');

// Secure session settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('FINDITSESS');
    session_start();
}

set_exception_handler(function (Throwable $e) {
    error_log('FindIt error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $page = ROOT_PATH . '/500.php';
    if (is_file($page)) { include $page; } else { echo 'Something went wrong.'; }
    exit;
});

// Private biometric storage is deliberately outside the web document root.
// Generate the 32-byte key with scripts/install-admin.php --init-key.
define('FINDIT_PRIVATE_DIR', dirname(dirname(ROOT_PATH)) . DIRECTORY_SEPARATOR . 'findit_private');
define('FINDIT_BIOMETRIC_DIR', FINDIT_PRIVATE_DIR . DIRECTORY_SEPARATOR . 'biometric');
define('FINDIT_BIOMETRIC_KEY_FILE', FINDIT_PRIVATE_DIR . DIRECTORY_SEPARATOR . 'biometric.key');
define('SESSION_IDLE_TIMEOUT', 1800);
