<?php
/**
 * Admin Sidebar Menu
 * Happy Bird's Nest - Admin Panel
 */

// Get current page and directory
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Function to check if menu item is active
function isMenuActive($page, $dir = '') {
    global $current_page, $current_dir;
    
    // If checking for a directory (submenu like products, news, etc.)
    if ($dir) {
        return $current_dir === $dir;
    }
    
    // If checking for a page (like Dashboard)
    if ($page && $current_page === $page) {
        // Dashboard should only be active when in admin root directory
        // If current_dir is 'admin', we're in admin/index.php (Dashboard)
        // If current_dir is something else like 'news', 'products', etc., it's not Dashboard
        if ($page === 'index.php') {
            // Only active when we're in admin root directory
            return $current_dir === 'admin';
        }
        return true;
    }
    
    return false;
}

// Get current admin info
$current_admin = getCurrentAdminInfo();
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <h2 class="font-playfair fw-bold text-gold mb-0">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </h2>
            <small class="text-muted">Admin Panel</small>
        </div>
    </div>
    
    <div class="sidebar-user">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <div class="user-name font-crimson fw-semibold"><?php echo htmlspecialchars($current_admin['full_name'] ?? 'Admin'); ?></div>
                <div class="user-role small text-muted"><?php 
                    $role_names = [
                        'super_admin' => 'Super Admin',
                        'admin' => 'Quản trị viên',
                        'editor' => 'Biên tập viên'
                    ];
                    echo $role_names[$_SESSION['admin_role'] ?? 'admin'] ?? 'Admin';
                ?></div>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <ul class="menu-list">
            <!-- Dashboard -->
            <li class="menu-item <?php echo isMenuActive('index.php') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/index.php" class="menu-link">
                    <i class="fas fa-home menu-icon"></i>
                    <span class="menu-text">Dashboard</span>
                </a>
            </li>
            
            <!-- Products -->
            <li class="menu-item <?php echo isMenuActive('', 'products') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/products/index.php" class="menu-link">
                    <i class="fas fa-box menu-icon"></i>
                    <span class="menu-text">Sản Phẩm</span>
                </a>
            </li>
            
            <!-- Categories -->
            <li class="menu-item <?php echo isMenuActive('', 'categories') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/categories/index.php" class="menu-link">
                    <i class="fas fa-tags menu-icon"></i>
                    <span class="menu-text">Danh Mục</span>
                </a>
            </li>
            
            <!-- Orders -->
            <li class="menu-item <?php echo isMenuActive('', 'orders') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/orders/index.php" class="menu-link">
                    <i class="fas fa-shopping-cart menu-icon"></i>
                    <span class="menu-text">Đơn Hàng</span>
                    <?php
                    // Get pending orders count
                    if (!isset($pending_orders_count)) {
                        try {
                            $db = getConnection();
                            $pending_stmt = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'");
                            $pending_orders_count = $pending_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        } catch (PDOException $e) {
                            $pending_orders_count = 0;
                        }
                    }
                    if ($pending_orders_count > 0):
                    ?>
                        <span class="badge badge-pending"><?php echo $pending_orders_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- News -->
            <li class="menu-item <?php echo isMenuActive('', 'news') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/news/index.php" class="menu-link">
                    <i class="fas fa-newspaper menu-icon"></i>
                    <span class="menu-text">Tin Tức</span>
                </a>
            </li>
            
            <!-- Reviews -->
            <li class="menu-item <?php echo isMenuActive('', 'reviews') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/reviews/index.php" class="menu-link">
                    <i class="fas fa-star menu-icon"></i>
                    <span class="menu-text">Đánh Giá</span>
                    <?php
                    // Get pending reviews count
                    if (!isset($pending_reviews_count)) {
                        try {
                            $db = getConnection();
                            $pending_stmt = $db->query("SELECT COUNT(*) as count FROM product_reviews WHERE is_approved = 0");
                            $pending_reviews_count = $pending_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        } catch (PDOException $e) {
                            $pending_reviews_count = 0;
                        }
                    }
                    if ($pending_reviews_count > 0):
                    ?>
                        <span class="badge badge-pending"><?php echo $pending_reviews_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Users -->
            <li class="menu-item <?php echo isMenuActive('', 'users') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/users/index.php" class="menu-link">
                    <i class="fas fa-users menu-icon"></i>
                    <span class="menu-text">Người Dùng</span>
                </a>
            </li>
            
            <!-- Coupons -->
            <li class="menu-item <?php echo isMenuActive('', 'coupons') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/coupons/index.php" class="menu-link">
                    <i class="fas fa-ticket-alt menu-icon"></i>
                    <span class="menu-text">Mã Giảm Giá</span>
                </a>
            </li>
            
            <!-- Contacts -->
            <li class="menu-item <?php echo isMenuActive('', 'contacts') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/contacts/index.php" class="menu-link">
                    <i class="fas fa-envelope menu-icon"></i>
                    <span class="menu-text">Liên Hệ</span>
                    <?php
                    // Dynamic new contacts badge
                    if (!isset($new_contacts_count)) {
                        try {
                            $db = getConnection();
                            $new_contacts_count = (int)$db->query("SELECT COUNT(*) as c FROM contacts WHERE status = 'new'")->fetch(PDO::FETCH_ASSOC)['c'];
                        } catch (PDOException $e) {
                            $new_contacts_count = 0;
                        }
                    }
                    if ($new_contacts_count > 0):
                    ?>
                        <span class="badge badge-pending"><?php echo $new_contacts_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Settings -->
            <li class="menu-item <?php echo isMenuActive('', 'settings') ? 'active' : ''; ?>">
                <a href="<?php echo SITE_URL; ?>/admin/settings/index.php" class="menu-link">
                    <i class="fas fa-cog menu-icon"></i>
                    <span class="menu-text">Cài Đặt</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <a href="<?php echo SITE_URL; ?>/auth/logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt me-2"></i>Đăng Xuất
        </a>
        <a href="<?php echo SITE_URL; ?>" class="view-site-link" target="_blank">
            <i class="fas fa-external-link-alt me-2"></i>Xem Website
        </a>
    </div>
</aside>

<style>
.admin-sidebar {
    width: 280px;
    height: 100vh;
    background: var(--pure-white);
    border-right: 1px solid #e0e0e0;
    display: flex;
    flex-direction: column;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
    overflow-y: auto;
}

.sidebar-header {
    padding: 25px 20px;
    border-bottom: 1px solid #e0e0e0;
    background: var(--soft-gray);
}

.sidebar-brand h2 {
    font-size: 1.5rem;
    margin-bottom: 5px;
}

.sidebar-user {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-avatar {
    width: 50px;
    height: 50px;
    background: var(--metallic-gold);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
}

.user-name {
    font-size: 1rem;
    color: var(--text-dark);
}

.sidebar-menu {
    flex: 1;
    padding: 15px 0;
    overflow-y: auto;
}

.menu-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-item {
    margin-bottom: 5px;
}

.menu-link {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: var(--text-dark);
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
}

.menu-link:hover {
    background: var(--soft-gray);
    color: var(--primary-gold);
}

.menu-item.active .menu-link {
    background: var(--light-gold);
    color: var(--dark-gold);
    border-left: 3px solid var(--primary-gold);
}

.menu-icon {
    width: 20px;
    text-align: center;
    margin-right: 12px;
    font-size: 1.1rem;
}

.menu-text {
    flex: 1;
    font-weight: 500;
}

.badge {
    background: var(--primary-gold);
    color: white;
    font-size: 0.75rem;
    padding: 3px 8px;
    border-radius: 12px;
    font-weight: 600;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
    background: var(--soft-gray);
}

.logout-link,
.view-site-link {
    display: block;
    padding: 10px 15px;
    color: var(--text-dark);
    text-decoration: none;
    border-radius: 8px;
    margin-bottom: 8px;
    transition: all 0.3s ease;
    text-align: center;
}

.logout-link {
    background: #dc3545;
    color: white;
}

.logout-link:hover {
    background: #c82333;
    color: white;
}

.view-site-link {
    background: var(--soft-gray);
    border: 1px solid #e0e0e0;
}

.view-site-link:hover {
    background: var(--light-gold);
    border-color: var(--primary-gold);
    color: var(--dark-gold);
}

/* Scrollbar */
.admin-sidebar::-webkit-scrollbar {
    width: 6px;
}

.admin-sidebar::-webkit-scrollbar-track {
    background: var(--soft-gray);
}

.admin-sidebar::-webkit-scrollbar-thumb {
    background: var(--primary-gold);
    border-radius: 3px;
}

.admin-sidebar::-webkit-scrollbar-thumb:hover {
    background: var(--dark-gold);
}
</style>

