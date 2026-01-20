<?php
/**
 * Application Configuration
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Application paths
define('APP_ROOT', dirname(__DIR__));
define('APP_URL', 'http://localhost:8888/demos/qr-invoice-app');

// Storage paths
define('STORAGE_PATH', APP_ROOT . '/storage');
define('INVOICES_PATH', STORAGE_PATH . '/invoices');
define('TEMP_PATH', STORAGE_PATH . '/temp');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF Token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting settings
define('MAX_PASSWORD_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 300); // 5 minutes in seconds

// PDF settings (prefixed to avoid TCPDF conflicts)
define('APP_PDF_AUTHOR', 'QR Invoice App');
define('APP_PDF_TITLE_PREFIX', 'Invoice');

// Email settings (can be overridden by database settings)
define('MAIL_FROM_NAME', 'QR Invoice App');

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'png', 'jpg', 'jpeg']);

// Invoice settings
define('INVOICE_NUMBER_FORMAT', 'INV-%s-%04d'); // INV-YYYYMMDD-0001

// Autoload classes
spl_autoload_register(function ($class) {
    $file = APP_ROOT . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Include required files
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/includes/functions.php';
