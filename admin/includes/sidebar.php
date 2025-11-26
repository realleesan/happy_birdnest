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
<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <h2 class="font-playfair fw-bold text-gold mb-0">
                <i class="fas fa-shield-alt me-2"></i><?php echo SITE_NAME; ?>
            </h2>
            <small class="text-muted">Admin Panel</small>
        </div>
        <button class="sidebar-close-btn d-lg-none" id="sidebarCloseBtn" aria-label="Đóng menu">
            <i class="fas fa-times"></i>
        </button>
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
    box-shadow: 2px 0 8px rgba(0, 0, 0, 0.05);
    margin: 0;
    padding: 0;
}

.sidebar-header {
    padding: 25px 20px;
    padding-right: 60px;
    border-bottom: 1px solid #e0e0e0;
    background: linear-gradient(135deg, var(--soft-gray) 0%, #ffffff 100%);
    position: relative;
    flex-shrink: 0;
}

.sidebar-brand h2 {
    font-size: 1.5rem;
    margin-bottom: 5px;
}

.sidebar-user {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    flex-shrink: 0;
    background: var(--pure-white);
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
    transition: all 0.25s ease;
    position: relative;
    border-radius: 0 25px 25px 0;
    margin-right: 10px;
}

.menu-link:hover {
    background: var(--soft-gray);
    color: var(--primary-gold);
}

.menu-item.active .menu-link {
    background: linear-gradient(90deg, var(--light-gold) 0%, rgba(253, 242, 199, 0.5) 100%);
    color: var(--dark-gold);
    border-left: 3px solid var(--primary-gold);
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(242, 217, 141, 0.2);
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
    background: linear-gradient(135deg, #ffffff 0%, var(--soft-gray) 100%);
    flex-shrink: 0;
    margin-top: auto;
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

/* Sidebar Close Button */
.sidebar-close-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: var(--pure-white);
    border: 2px solid #e0e0e0;
    font-size: 1.1rem;
    color: var(--text-dark);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    z-index: 10;
}

.sidebar-close-btn:hover {
    background: var(--primary-gold);
    border-color: var(--primary-gold);
    color: white;
    transform: rotate(90deg);
    box-shadow: 0 4px 12px rgba(242, 217, 141, 0.4);
}

/* Sidebar Overlay */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    z-index: 999;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sidebar-overlay.active {
    display: block;
    opacity: 1;
}

/* Responsive Styles */
@media (max-width: 991px) {
    .admin-sidebar {
        transform: translateX(-100%);
        transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: none;
        width: 100%;
        max-width: 100%;
        top: 0;
        left: 0;
        height: 100vh;
        height: 100dvh; /* Dynamic viewport height for mobile */
        margin: 0;
        padding: 0;
        border-radius: 0;
    }
    
    .admin-sidebar.active {
        transform: translateX(0);
        box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
    }
    
    .sidebar-header {
        position: relative;
        padding-top: 20px;
        margin: 0;
    }
    
    .sidebar-brand h2 {
        font-size: 1.3rem;
    }
}

@media (min-width: 992px) {
    .sidebar-close-btn {
        display: none !important;
    }
    
    .sidebar-overlay {
        display: none !important;
    }
}
</style>

<script>
// Sidebar Toggle Functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    
    // Function to open sidebar
    function openSidebar() {
        overlay.style.display = 'block';
        // Force reflow
        void overlay.offsetWidth;
        setTimeout(() => {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        }, 10);
        document.body.style.overflow = 'hidden';
        document.body.style.padding = '0';
        document.body.style.margin = '0';
        document.documentElement.style.overflow = 'hidden';
    }
    
    // Function to close sidebar
    function closeSidebar() {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        setTimeout(() => {
            overlay.style.display = 'none';
            document.body.style.overflow = '';
            document.body.style.padding = '';
            document.body.style.margin = '';
            document.documentElement.style.overflow = '';
        }, 300);
    }
    
    // Close button click
    if (closeBtn) {
        closeBtn.addEventListener('click', closeSidebar);
    }
    
    // Overlay click to close
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }
    
    // Expose toggle function globally for header button
    window.toggleAdminSidebar = function() {
        if (sidebar.classList.contains('active')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    };
    
    // Close sidebar when clicking on menu links (mobile)
    const menuLinks = sidebar.querySelectorAll('.menu-link');
    menuLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 992) {
                closeSidebar();
            }
        });
    });
});
</script>

