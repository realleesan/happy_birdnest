<?php
/**
 * Admin Authentication Helper
 * Happy Bird's Nest - Admin Panel
 * Uses shared authentication system from auth/auth.php
 */

// Include shared auth functions (already handles session)
require_once __DIR__ . '/../../auth/auth.php';
require_once __DIR__ . '/../../includes/database.php';

/**
 * Check if admin is logged in
 * @return bool
 */
function isAdminLoggedIn() {
    return isAdmin(); // Use shared function
}

/**
 * Require admin to be logged in, redirect to login if not
 */
function requireAdminLogin() {
    if (!isAdmin()) {
        $login_url = SITE_URL . '/auth/login.php';
        if (isset($_SERVER['REQUEST_URI'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        }
        header('Location: ' . $login_url);
        exit;
    }
}

/**
 * Check if admin has specific role
 * @param string|array $roles Role(s) to check
 * @return bool
 */
function hasAdminRole($roles) {
    if (!isAdmin()) {
        return false;
    }
    
    $user_role = $_SESSION['admin_role'] ?? '';
    
    if (is_array($roles)) {
        return in_array($user_role, $roles);
    }
    
    return $user_role === $roles;
}

/**
 * Require admin to have specific role
 * @param string|array $roles Required role(s)
 */
function requireAdminRole($roles) {
    requireAdminLogin();
    
    if (!hasAdminRole($roles)) {
        header('Location: ' . SITE_URL . '/admin/index.php?error=access_denied');
        exit;
    }
}

/**
 * Get current admin user info
 * @return array|null
 */
function getCurrentAdminInfo() {
    if (!isAdmin()) {
        return null;
    }
    
    $db = getConnection();
    // Get from users table using admin_id (which is user_id in this case)
    $stmt = $db->prepare("SELECT user_id as admin_id, username, email as admin_email, 
                          first_name, last_name,
                          CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name,
                          COALESCE(role, 'admin') as role, is_active 
                          FROM users WHERE user_id = :admin_id");
    $stmt->execute(['admin_id' => $_SESSION['admin_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        // Format to match expected structure
        $admin['admin_id'] = $admin['admin_id'];
        $admin['username'] = $admin['username'] ?? $admin['admin_email'];
        $admin['email'] = $admin['admin_email'];
        $admin['full_name'] = trim($admin['full_name']);
        if (empty($admin['full_name'])) {
            $admin['full_name'] = $admin['username'];
        }
        $admin['role'] = $admin['role'];
    }
    
    return $admin;
}

// Auto-require admin login for all admin pages
if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
    requireAdminLogin();
}
?>

