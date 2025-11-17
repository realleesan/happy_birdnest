<?php
/**
 * Admin Dashboard
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Dashboard';
$breadcrumbs = [
    ['url' => 'index.php', 'label' => 'Dashboard']
];

require_once __DIR__ . '/includes/header.php';

// Add link to homepage for admin to work as normal user
$homepage_url = SITE_URL . '/';

// Get database connection
$db = getConnection();

// Get statistics
try {
    // Total orders
    $total_orders = $db->query("SELECT COUNT(*) as total FROM orders")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total revenue
    $total_revenue = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Total products
    $total_products = $db->query("SELECT COUNT(*) as total FROM products")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total users
    $total_users = $db->query("SELECT COUNT(*) as total FROM users")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Pending orders
    $pending_orders = $db->query("SELECT COUNT(*) as total FROM orders WHERE order_status IN ('pending', 'confirmed')")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Today's orders
    $today_orders = $db->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Today's revenue
    $today_revenue = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Low stock products (stock_quantity < 10)
    $low_stock = $db->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity < 10 AND is_active = 1")->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Recent orders
    $recent_orders = $db->query("
        SELECT o.*, u.first_name, u.last_name, u.email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Top selling products
    $top_products = $db->query("
        SELECT p.product_id, p.product_name, p.price, SUM(oi.quantity) as total_sold, SUM(oi.total_price) as total_revenue
        FROM products p
        INNER JOIN order_items oi ON p.product_id = oi.product_id
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $total_orders = 0;
    $total_revenue = 0;
    $total_products = 0;
    $total_users = 0;
    $pending_orders = 0;
    $today_orders = 0;
    $today_revenue = 0;
    $low_stock = 0;
    $recent_orders = [];
    $top_products = [];
}

function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'processing' => 'primary',
        'shipping' => 'info',
        'delivered' => 'success',
        'cancelled' => 'danger'
    ];
    $colors = [
        'pending' => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao',
        'delivered' => 'Đã giao',
        'cancelled' => 'Đã hủy'
    ];
    $badge = $badges[$status] ?? 'secondary';
    $label = $colors[$status] ?? $status;
    return "<span class='badge bg-{$badge}'>{$label}</span>";
}
?>

<!-- Admin Notice -->
<div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
    <div>
        <i class="fas fa-info-circle me-2"></i>
        <strong>Bạn đang ở chế độ quản trị.</strong> Sử dụng nút bên dưới để quay về trang chủ và hoạt động như người dùng bình thường.
    </div>
    <a href="<?php echo $homepage_url; ?>" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-home me-1"></i>Về Trang Chủ
    </a>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-number"><?php echo number_format($total_orders); ?></div>
            <p class="stat-label mb-0">Tổng Đơn Hàng</p>
            <small class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $today_orders; ?> hôm nay</small>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-number"><?php echo formatCurrency($total_revenue); ?></div>
            <p class="stat-label mb-0">Tổng Doanh Thu</p>
            <small class="text-success"><i class="fas fa-arrow-up"></i> <?php echo formatCurrency($today_revenue); ?> hôm nay</small>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-number"><?php echo number_format($total_products); ?></div>
            <p class="stat-label mb-0">Sản Phẩm</p>
            <?php if ($low_stock > 0): ?>
                <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo $low_stock; ?> sản phẩm sắp hết</small>
            <?php else: ?>
                <small class="text-success"><i class="fas fa-check"></i> Tất cả đều đủ</small>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?php echo number_format($total_users); ?></div>
            <p class="stat-label mb-0">Người Dùng</p>
            <small class="text-info"><i class="fas fa-info-circle"></i> <?php echo $pending_orders; ?> đơn chờ xử lý</small>
        </div>
    </div>
</div>

<!-- Recent Orders and Top Products -->
<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-clock me-2 text-gold"></i>Đơn Hàng Gần Đây
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($recent_orders) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Khách Hàng</th>
                                    <th>Tổng Tiền</th>
                                    <th>Trạng Thái</th>
                                    <th>Ngày Tạo</th>
                                    <th>Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($order['order_code']); ?></strong></td>
                                        <td>
                                            <?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($order['email'] ?? ''); ?></small>
                                        </td>
                                        <td><strong><?php echo formatCurrency($order['total_amount']); ?></strong></td>
                                        <td><?php echo getStatusBadge($order['order_status']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/admin/orders/view.php?id=<?php echo $order['order_id']; ?>" 
                                               class="btn btn-sm btn-outline-gold">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Chưa có đơn hàng nào</p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (count($recent_orders) > 0): ?>
                <div class="card-footer bg-white border-top">
                    <a href="<?php echo SITE_URL; ?>/admin/orders/index.php" class="btn btn-sm btn-gold">
                        Xem Tất Cả <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Top Products -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-star me-2 text-gold"></i>Sản Phẩm Bán Chạy
                </h5>
            </div>
            <div class="card-body">
                <?php if (count($top_products) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($top_products as $index => $product): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-gold me-2"><?php echo $index + 1; ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                            <small class="text-muted">Đã bán: <?php echo number_format($product['total_sold']); ?></small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-gold"><?php echo formatCurrency($product['total_revenue']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-box fa-2x text-muted mb-2"></i>
                        <p class="text-muted mb-0">Chưa có dữ liệu</p>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (count($top_products) > 0): ?>
                <div class="card-footer bg-white border-top">
                    <a href="<?php echo SITE_URL; ?>/admin/products/index.php" class="btn btn-sm btn-gold w-100">
                        Quản Lý Sản Phẩm <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

