<?php
/**
 * Account Sidebar Component
 * 
 * @param array $user User data array
 * @param string $active_page The currently active page (e.g., 'account', 'orders', 'wishlist', 'addresses', 'change-password')
 */
if (!isset($user) || !is_array($user)) {
    // If user data is not provided, try to get it from session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $user = $_SESSION['user'] ?? [];
}

// Set default values
$full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$join_date = $user['created_at'] ?? date('Y-m-d H:i:s');
$points = $user['loyalty_points'] ?? 0;

// Calculate loyalty level and progress
$next_level = 0;
$current_level = 'Đồng';
$next_level_points = 1000;
$progress = min(100, ($points / $next_level_points) * 100);

if ($points >= 5000) {
    $current_level = 'Bạch Kim';
    $next_level = 'Đạt cấp cao nhất';
    $progress = 100;
} elseif ($points >= 2000) {
    $current_level = 'Vàng';
    $next_level = 'Bạch Kim';
    $next_level_points = 5000;
    $progress = (($points - 2000) / 3000) * 100;
} elseif ($points >= 1000) {
    $current_level = 'Bạc';
    $next_level = 'Vàng';
    $next_level_points = 2000;
    $progress = (($points - 1000) / 1000) * 100;
} else {
    $next_level = 'Bạc';
    $next_level_points = 1000;
    $progress = ($points / 1000) * 100;
}

// Set active page class function
function isSidebarActive($page, $current_page) {
    return $page === $current_page ? 'active' : '';
}
?>

<!-- Account Sidebar -->
<div class="col-lg-3 mb-4 mb-lg-0">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body text-center p-4">
            <div class="position-relative d-inline-block mb-3">
                <img src="<?php echo !empty($user['avatar_url']) ? htmlspecialchars(ensureHttps($user['avatar_url'])) : 'https://ui-avatars.com/api/?name=' . urlencode($full_name); ?>" 
                     alt="User Avatar" class="rounded-circle" width="100" height="100" style="object-fit: cover;">
                <button class="btn btn-gold btn-sm rounded-circle position-absolute bottom-0 end-0 p-0 d-flex align-items-center justify-content-center" 
                        style="width: 30px; height: 30px; transform: translate(25%, 25%);" 
                        data-bs-toggle="tooltip" 
                        data-bs-placement="right"
                        title="Đổi ảnh đại diện">
                    <i class="fas fa-camera" style="font-size: 0.8rem;"></i>
                </button>
            </div>
            <h5 class="mb-1 font-crimson fw-semibold"><?php echo htmlspecialchars($full_name ?: 'Khách'); ?></h5>
            <p class="text-muted small mb-3">Thành viên từ <?php echo date('d/m/Y', strtotime($join_date)); ?></p>
        </div>
        <div class="list-group list-group-flush">
            <?php require_once __DIR__ . '/../config.php'; ?>
            <a href="<?php echo SITE_URL; ?>/account" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('account', $active_page ?? ''); ?>">
                <i class="fas fa-user-circle me-2"></i> Thông tin tài khoản
            </a>
            <a href="<?php echo SITE_URL; ?>/cart" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('cart', $active_page ?? ''); ?>">
                <i class="fas fa-shopping-cart me-2"></i> Giỏ hàng
            </a>
            <a href="<?php echo SITE_URL; ?>/orders" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('orders', $active_page ?? ''); ?>">
                <i class="fas fa-shopping-bag me-2"></i> Đơn hàng
            </a>
            <a href="<?php echo SITE_URL; ?>/wishlist" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('wishlist', $active_page ?? ''); ?>">
                <i class="fas fa-heart me-2"></i> Yêu thích
            </a>
            <a href="<?php echo SITE_URL; ?>/addresses" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('addresses', $active_page ?? ''); ?>">
                <i class="fas fa-map-marker-alt me-2"></i> Sổ địa chỉ
            </a>
            <a href="<?php echo SITE_URL; ?>/change-password" class="list-group-item list-group-item-action border-0 py-3 px-4 <?php echo isSidebarActive('change-password', $active_page ?? ''); ?>">
                <i class="fas fa-key me-2"></i> Đổi mật khẩu
            </a>
            <a href="<?php echo SITE_URL; ?>/auth/logout.php" class="list-group-item list-group-item-action text-danger border-0 py-3 px-4">
                <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h6 class="font-crimson fw-semibold mb-3">Phần thưởng thành viên</h6>
            <div class="d-flex align-items-center mb-3">
                <div class="me-3">
                    <i class="fas fa-coins fa-2x" style="color: #d4af37;"></i>
                </div>
                <div>
                    <p class="mb-0 small text-muted">Điểm tích lũy</p>
                    <h5 class="mb-0 font-crimson fw-bold"><?php echo number_format($points); ?> <span class="text-muted small">điểm</span></h5>
                </div>
            </div>
            <div class="progress mb-3" style="height: 8px;">
                <div class="progress-bar bg-gold" role="progressbar" style="width: <?php echo $progress; ?>%;" 
                     aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <p class="small text-muted mb-0">
                <?php if ($next_level === 'Đạt cấp cao nhất'): ?>
                    Đã đạt cấp độ cao nhất
                <?php else: ?>
                    Còn <?php echo number_format($next_level_points - $points); ?> điểm để lên cấp độ <?php echo $next_level; ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<style>
    /* Sidebar styles */
    .list-group-item {
        border: none;
        padding: 12px 20px;
        color: #333;
        border-left: 3px solid transparent;
        transition: all 0.2s;
    }

    .list-group-item-action:hover, 
    .list-group-item-action.active {
        background-color: rgba(212, 175, 55, 0.1);
        color: var(--primary-gold, #d4af37);
        border-left-color: var(--primary-gold, #d4af37);
    }

    .list-group-item i {
        width: 20px;
        text-align: center;
    }

    .card {
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
</style>