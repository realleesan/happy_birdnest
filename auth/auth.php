<?php
/**
 * Authentication Helper Functions
 */

// Include config trước để force HTTPS redirect nếu cần
require_once __DIR__ . '/../includes/config.php';

// Include database connection
require_once __DIR__ . '/../includes/database.php';

// Initialize session only once per request
if (!isset($GLOBALS['session_initialized'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $GLOBALS['session_initialized'] = true;
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if current user is admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true && isset($_SESSION['admin_id']);
}

/**
 * Require user to be logged in
 * Redirects to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        require_once __DIR__ . '/../includes/config.php';
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . SITE_URL . '/login');
        exit();
    }
}

/**
 * Require admin privileges
 * Redirects to home page if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        require_once __DIR__ . '/../includes/config.php';
        header('Location: ' . SITE_URL . '/');
        exit();
    }
}

/**
 * Redirect if already logged in
 * Useful for login/register pages
 */
function redirectIfLoggedIn() {
    if (isLoggedIn() || isAdmin()) {
        if (isAdmin()) {
            header('Location: ' . SITE_URL . '/admin/index.php');
        } else {
            header('Location: ' . SITE_URL . '/');
        }
        exit();
    }
}

/**
 * Get current user data
 * @return array|null User data or null if not logged in
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user data: " . $e->getMessage());
        return null;
    }
}
