<?php
/**
 * View User Details
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Chi Tiết Người Dùng';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Người Dùng'],
    ['url' => 'view.php', 'label' => 'Chi Tiết']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get user ID
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get user details
try {
    $stmt = $db->prepare("
        SELECT u.*, 
               COALESCE(u.role, 'user') as role,
               COALESCE(u.username, u.email) as username,
               (SELECT COUNT(*) FROM orders WHERE user_id = u.user_id) as total_orders,
               (SELECT COUNT(*) FROM orders WHERE user_id = u.user_id AND payment_status = 'paid') as paid_orders,
               (SELECT SUM(total_amount) FROM orders WHERE user_id = u.user_id AND payment_status = 'paid') as total_spent,
               (SELECT COUNT(*) FROM product_reviews WHERE user_id = u.user_id) as total_reviews
        FROM users u
        WHERE u.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
    // Get recent orders
    $orders_stmt = $db->prepare("
        SELECT * FROM orders 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $orders_stmt->execute(['user_id' => $user_id]);
    $recent_orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get addresses
    $addresses_stmt = $db->prepare("
        SELECT * FROM addresses 
        WHERE user_id = :user_id 
        ORDER BY is_default DESC, created_at DESC
    ");
    $addresses_stmt->execute(['user_id' => $user_id]);
    $addresses = $addresses_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get reviews
    $reviews_stmt = $db->prepare("
        SELECT r.*, p.product_name, p.product_slug
        FROM product_reviews r
        LEFT JOIN products p ON r.product_id = p.product_id
        WHERE r.user_id = :user_id
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $reviews_stmt->execute(['user_id' => $user_id]);
    $reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("View User Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y H:i:s', strtotime($date));
}

function formatCurrency($amount) {
    if (empty($amount)) return '0 ₫';
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function getLevelBadge($level) {
    $badges = [
        'bronze' => 'bg-secondary',
        'silver' => 'bg-light text-dark',
        'gold' => 'bg-warning',
        'platinum' => 'bg-info'
    ];
    $labels = [
        'bronze' => 'Đồng',
        'silver' => 'Bạc',
        'gold' => 'Vàng',
        'platinum' => 'Bạch Kim'
    ];
    $class = $badges[$level] ?? 'bg-secondary';
    $label = $labels[$level] ?? ucfirst($level);
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'bg-warning',
        'confirmed' => 'bg-info',
        'processing' => 'bg-primary',
        'shipping' => 'bg-info',
        'delivered' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    $labels = [
        'pending' => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao',
        'delivered' => 'Đã giao',
        'cancelled' => 'Đã hủy'
    ];
    $class = $badges[$status] ?? 'bg-secondary';
    $label = $labels[$status] ?? ucfirst($status);
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}
?>

<div class="row g-4">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- User Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-user me-2"></i>Thông Tin Người Dùng
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center mb-3">
                        <?php if (!empty($user['avatar_url'])): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" 
                                 alt="Avatar" 
                                 class="img-fluid rounded-circle mb-2"
                                 style="width: 120px; height: 120px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" 
                                 style="width: 120px; height: 120px;">
                                <i class="fas fa-user fa-3x text-white"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <?php if ($user['is_active']): ?>
                                <span class="badge bg-success">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Ngừng hoạt động</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <table class="table table-borderless">
                            <tr>
                                <th style="width: 150px;">Họ và Tên:</th>
                                <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Username:</th>
                                <td>@<?php echo htmlspecialchars($user['username']); ?></td>
                            </tr>
                            <tr>
                                <th>Số Điện Thoại:</th>
                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Ngày Sinh:</th>
                                <td><?php echo !empty($user['date_of_birth']) ? date('d/m/Y', strtotime($user['date_of_birth'])) : 'N/A'; ?></td>
                            </tr>
                            <tr>
                                <th>Giới Tính:</th>
                                <td>
                                    <?php 
                                    $genders = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];
                                    echo $genders[$user['gender']] ?? 'N/A';
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Cấp Độ:</th>
                                <td><?php echo getLevelBadge($user['user_level']); ?></td>
                            </tr>
                            <tr>
                                <th>Điểm Tích Lũy:</th>
                                <td><strong><?php echo number_format($user['loyalty_points'] ?? 0); ?></strong> điểm</td>
                            </tr>
                            <tr>
                                <th>Vai Trò:</th>
                                <td>
                                    <?php 
                                    $role = strtolower($user['role']);
                                    if (in_array($role, ['admin', 'super_admin'])): 
                                    ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">User</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Email Verified:</th>
                                <td>
                                    <?php if ($user['email_verified']): ?>
                                        <span class="badge bg-success"><i class="fas fa-check me-1"></i>Đã xác thực</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning"><i class="fas fa-times me-1"></i>Chưa xác thực</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Ngày Tạo:</th>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                            </tr>
                            <tr>
                                <th>Đăng Nhập Cuối:</th>
                                <td><?php echo formatDate($user['last_login']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-gold mb-0"><?php echo number_format($user['total_orders']); ?></h3>
                        <small class="text-muted">Tổng Đơn Hàng</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-gold mb-0"><?php echo number_format($user['paid_orders']); ?></h3>
                        <small class="text-muted">Đơn Đã Thanh Toán</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-gold mb-0"><?php echo formatCurrency($user['total_spent']); ?></h3>
                        <small class="text-muted">Tổng Chi Tiêu</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h3 class="text-gold mb-0"><?php echo number_format($user['total_reviews']); ?></h3>
                        <small class="text-muted">Đánh Giá</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Orders -->
        <?php if (count($recent_orders) > 0): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">
                        <i class="fas fa-shopping-cart me-2"></i>Đơn Hàng Gần Đây
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Ngày</th>
                                    <th>Tổng Tiền</th>
                                    <th>Trạng Thái</th>
                                    <th>Thanh Toán</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                                        <td><?php echo formatDate($order['created_at']); ?></td>
                                        <td><?php echo formatCurrency($order['total_amount']); ?></td>
                                        <td><?php echo getStatusBadge($order['order_status']); ?></td>
                                        <td>
                                            <?php 
                                            $payment_status = [
                                                'unpaid' => '<span class="badge bg-danger">Chưa trả</span>',
                                                'paid' => '<span class="badge bg-success">Đã trả</span>',
                                                'refunded' => '<span class="badge bg-warning">Hoàn tiền</span>'
                                            ];
                                            echo $payment_status[$order['payment_status']] ?? '';
                                            ?>
                                        </td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/admin/orders/view.php?id=<?php echo $order['order_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Reviews -->
        <?php if (count($reviews) > 0): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">
                        <i class="fas fa-star me-2"></i>Đánh Giá Gần Đây
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($reviews as $review): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong><?php echo htmlspecialchars($review['product_name']); ?></strong>
                                    <div class="small text-muted">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo formatDate($review['created_at']); ?></small>
                            </div>
                            <?php if (!empty($review['title'])): ?>
                                <div class="fw-semibold mb-1"><?php echo htmlspecialchars($review['title']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($review['comment'])): ?>
                                <p class="mb-0 small"><?php echo htmlspecialchars(mb_substr($review['comment'], 0, 100)); ?>...</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Addresses -->
        <?php if (count($addresses) > 0): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">
                        <i class="fas fa-map-marker-alt me-2"></i>Địa Chỉ
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($addresses as $address): ?>
                        <div class="mb-3 p-3 border rounded">
                            <?php if ($address['is_default']): ?>
                                <span class="badge bg-primary mb-2">Mặc định</span>
                            <?php endif; ?>
                            <div><strong><?php echo htmlspecialchars($address['recipient_name']); ?></strong></div>
                            <div><?php echo htmlspecialchars($address['phone']); ?></div>
                            <div class="small text-muted">
                                <?php echo htmlspecialchars($address['address_line1']); ?>
                                <?php if (!empty($address['address_line2'])): ?>
                                    <br><?php echo htmlspecialchars($address['address_line2']); ?>
                                <?php endif; ?>
                                <br><?php echo htmlspecialchars($address['ward'] . ', ' . $address['district'] . ', ' . $address['city']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Actions -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-cog me-2"></i>Thao Tác
                </h5>
            </div>
            <div class="card-body">
                <a href="edit.php?id=<?php echo $user['user_id']; ?>" class="btn btn-gold w-100 mb-2">
                    <i class="fas fa-edit me-2"></i>Sửa Thông Tin
                </a>
                <a href="index.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left me-2"></i>Quay Lại
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

