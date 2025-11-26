<?php
/**
 * Configuration File for Happy Bird's Nest
 * 
 * This file contains all the configuration settings for the website.
 * Please do not modify this file unless you know what you're doing.
 */

// Force HTTPS redirect for production domain (MUST be first, before any output)
$is_production_redirect = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'happybirdnest.com') !== false;
if ($is_production_redirect && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on')) {
    // Check if behind proxy/load balancer
    if (!isset($_SERVER['HTTP_X_FORWARDED_PROTO']) || $_SERVER['HTTP_X_FORWARDED_PROTO'] !== 'https') {
        // Redirect to HTTPS
        $https_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . $https_url);
        exit();
    }
}

// Configure session cookie security for HTTPS
// Only set if session hasn't started yet (some files may start session before including config)
$is_production = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'happybirdnest.com') !== false;

if ($is_production && session_status() === PHP_SESSION_NONE) {
    // Secure session settings for production (HTTPS)
    // These MUST be set before session_start() is called
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', '1'); // Only send cookie over HTTPS
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Strict');
    
    // Set cookie parameters
    session_set_cookie_params([
        'lifetime' => 0, // Session cookie (expires when browser closes)
        'path' => '/',
        'domain' => '',
        'secure' => true, // HTTPS only
        'httponly' => true, // Prevent JavaScript access
        'samesite' => 'Strict' // CSRF protection
    ]);
}

// Site Information
define('SITE_NAME', 'Happy Bird\'s Nest');
define('SITE_TAGLINE', 'Tinh hoa yến sào Việt Nam');

// Auto-detect site URL (supports localhost, ngrok, and production)
function getSiteUrl() {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Production domain - happybirdnest.com - ALWAYS use HTTPS
    if (strpos($host, 'happybirdnest.com') !== false) {
        // Force HTTPS for production domain
        return 'https://' . $host;
    }
    
    // If running on ngrok, detect protocol
    if (strpos($host, 'ngrok') !== false || strpos($host, 'ngrok-free') !== false) {
        $protocol = 'http';
        if (
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
            (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] === 'https')
        ) {
            $protocol = 'https';
        }
        return $protocol . '://' . $host . '/happy_birdnest';
    }
    
    // Default to localhost for development
    return 'http://localhost/Happy_BirdNest';
}

define('SITE_URL', getSiteUrl());
define('ADMIN_EMAIL', 'admin@happybirdnest.vn');

// Design System - Fonts & Typography
// Chỉ sử dụng 2 font chính cho toàn bộ website
define('FONT_HEADINGS', '"Playfair Display", serif');  // Chỉ dùng cho tiêu đề lớn và văn bản thay thế logo
define('FONT_BODY', '"Crimson Text", serif');          // Dùng cho tất cả văn bản khác
define('FONT_NAVIGATION', '"Crimson Text", serif');    // Navigation dùng font body
define('FONT_BUTTONS', '"Crimson Text", serif');       // Buttons dùng font body

// Font Weights
define('FONT_WEIGHT_LIGHT', 300);
define('FONT_WEIGHT_REGULAR', 400);
define('FONT_WEIGHT_MEDIUM', 500);
define('FONT_WEIGHT_SEMIBOLD', 600);
define('FONT_WEIGHT_BOLD', 700);

// Font Sizes (in rem)
define('FONT_SIZE_BASE', '1.1rem');
define('FONT_SIZE_SMALL', '0.9rem');
define('FONT_SIZE_LARGE', '1.25rem');

// Line Heights
define('LINE_HEIGHT_BASE', 1.7);
define('LINE_HEIGHT_HEADING', 1.3);

// Color Palette - Primary Colors
define('COLOR_PRIMARY', '#D4AF37');      // Gold
define('COLOR_SECONDARY', '#1a1a1a');   // Dark Gray
define('COLOR_ACCENT', '#B8860B');      // Dark Goldenrod
define('COLOR_LIGHT', '#f8f9fa');        // Light Gray

// Color Palette - Text Colors
define('COLOR_TEXT_DARK', '#212529');    // Dark text
define('COLOR_TEXT_MEDIUM', '#495057');  // Medium text
define('COLOR_TEXT_LIGHT', '#6c757d');   // Light text

// Color Palette - Backgrounds
define('COLOR_BG_LIGHT', '#ffffff');     // White background
define('COLOR_BG_DARK', '#1a1a1a');      // Dark background
define('COLOR_BG_OFFWHITE', '#f8f9fa');  // Off-white background

// Color Palette - Status
define('COLOR_SUCCESS', '#28a745');      // Green
define('COLOR_INFO', '#17a2b8');         // Blue
define('COLOR_WARNING', '#ffc107');      // Yellow
define('COLOR_DANGER', '#dc3545');       // Red

// Layout & Spacing
define('CONTAINER_MAX_WIDTH', '1320px');
define('GRID_GUTTER', '30px');

// Breakpoints (Bootstrap 5)
define('BREAKPOINT_XS', '0');
define('BREAKPOINT_SM', '576px');
define('BREAKPOINT_MD', '768px');
define('BREAKPOINT_LG', '992px');
define('BREAKPOINT_XL', '1200px');
define('BREAKPOINT_XXL', '1400px');

// Database Configuration
// Auto-detect environment and use appropriate database settings
$is_production_db = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'happybirdnest.com') !== false;

if ($is_production_db) {
    // Production database settings
    define('DB_HOST', 'localhost');
    define('DB_USER', 'hap69489_yensaovlxx');
    define('DB_PASS', '21042005nhat');
    define('DB_NAME', 'hap69489_yensaovlxx');
} else {
    // Development database settings (localhost)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'happy_birdnest');
}

// Path Configuration
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

// URL Configuration
define('ASSETS_URL', SITE_URL . '/assets');
define('IMAGES_URL', SITE_URL . '/assets/images');
define('CSS_URL', SITE_URL . '/assets/css');
define('JS_URL', SITE_URL . '/assets/js');

/**
 * Ensure URL uses HTTPS for production domain
 * Converts HTTP URLs to HTTPS for happybirdnest.com
 * 
 * @param string $url The URL to process
 * @return string URL with HTTPS protocol for production domain
 */
function ensureHttps($url) {
    // If empty or already protocol-relative, return as is
    if (empty($url) || strpos($url, '//') === 0) {
        return $url;
    }
    
    // If it's a relative URL (starts with /), prepend SITE_URL
    if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
        return SITE_URL . $url;
    }
    
    // Check if it's for production domain
    $is_production = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'happybirdnest.com') !== false;
    
    if ($is_production) {
        // Convert http://happybirdnest.com to https://happybirdnest.com
        $url = preg_replace('/^http:\/\/(www\.)?happybirdnest\.com/i', 'https://$1happybirdnest.com', $url);
        // Convert any http:// URLs to https:// for production
        if (strpos($url, 'http://') === 0 && strpos($url, 'http://localhost') !== 0) {
            $url = str_replace('http://', 'https://', $url);
        }
    }
    
    return $url;
}

// Contact Information
define('CONTACT_PHONE', '1900 1234');
define('CONTACT_EMAIL', 'info@happybirdnest.vn');
define('CONTACT_ADDRESS1', '123 Đường ABC, Quận 1, TP.HCM');
define('CONTACT_ADDRESS2', '456 Đường XYZ, Quận Ba Đình, Hà Nội');
define('BUSINESS_HOURS_WEEKDAYS', '8:00 - 18:00');
define('BUSINESS_HOURS_WEEKENDS', '8:00 - 17:00');

// Social Media Links
define('SOCIAL_FACEBOOK', 'https://facebook.com/happybirdnest');
define('SOCIAL_INSTAGRAM', 'https://instagram.com/happybirdnest');
define('SOCIAL_YOUTUBE', 'https://youtube.com/@happybirdnest');
define('SOCIAL_TIKTOK', 'https://tiktok.com/@happybirdnest');
define('SOCIAL_ZALO', 'https://zalo.me/happybirdnest');

// E-commerce Settings
define('CURRENCY', 'VND');
define('CURRENCY_SYMBOL', '₫');
define('SHIPPING_FEE', 30000); // Default shipping fee in VND
define('FREE_SHIPPING_MIN_AMOUNT', 1000000); // Free shipping for orders over 1,000,000 VND

// Email Configuration
define('MAIL_HOST', 'smtp.happybirdnest.vn');
define('MAIL_USERNAME', 'noreply@happybirdnest.vn');
define('MAIL_PASSWORD', 'your_secure_password');
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls');

// Google Services
define('GOOGLE_ANALYTICS_ID', 'UA-XXXXX-Y');
define('GOOGLE_MAPS_API_KEY', 'your_google_maps_api_key');
define('GOOGLE_RECAPTCHA_SITE_KEY', '');
define('GOOGLE_RECAPTCHA_SECRET_KEY', '');

// Security Settings
define('ENVIRONMENT', 'development'); // 'development' or 'production'
define('DEBUG_MODE', true);
define('CSRF_PROTECTION', true);
define('PASSWORD_HASH_COST', 12);
define('ALLOWED_HTML_TAGS', '<p><a><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6><br><hr>');

// Image Settings
define('IMAGE_QUALITY', 85); // Image quality (0-100)
define('THUMBNAIL_WIDTH', 300);
define('THUMBNAIL_HEIGHT', 300);

// Pagination
define('ITEMS_PER_PAGE', 12);
define('ADMIN_ITEMS_PER_PAGE', 25);

// Cache Settings
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 3600); // 1 hour
define('BROWSER_CACHE_TIME', 86400); // 24 hours

// SEO Settings
define('SITE_KEYWORDS', 'yến sào, yến sào cao cấp, yến sào thiên nhiên, yến sào Việt Nam');
define('SITE_DESCRIPTION', 'Happy Bird\'s Nest - Cung cấp yến sào cao cấp, đảm bảo chất lượng, nguồn gốc rõ ràng');

// Social Media Open Graph
define('OG_IMAGE', SITE_URL . '/assets/images/og-image.jpg');
define('FB_APP_ID', ''); // Your Facebook App ID for social plugins

// Performance Settings
define('ENABLE_GZIP', true);
define('ENABLE_HTTP2', true);
define('ENABLE_BROWSER_CACHING', true);

// Maintenance Mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_ALLOWED_IPS', '127.0.0.1,::1');

// File Upload Settings
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Error Reporting
if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Start Session (session settings already configured at top of file)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-load classes (if needed in the future)
if (is_dir(INCLUDES_PATH . '/classes')) {
    spl_autoload_register(function ($class) {
        $file = INCLUDES_PATH . '/classes/' . str_replace('\\', '/', $class) . '.class.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

// Global Functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function format_currency($amount) {
    return number_format($amount, 0, ',', '.') . ' ' . CURRENCY_SYMBOL;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>
