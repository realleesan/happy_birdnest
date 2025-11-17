<?php
/**
 * Orders Management - List
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Đơn Hàng';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Đơn Hàng']
];

require_once __DIR__ . '/../includes/header.php';

// Get database connection
$db = getConnection();

// Pagination
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$payment_status_filter = isset($_GET['payment_status']) ? $_GET['payment_status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(o.order_code LIKE :search OR u.email LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "o.order_status = :status";
    $params[':status'] = $status_filter;
}

if ($payment_status_filter !== 'all') {
    $where_conditions[] = "o.payment_status = :payment_status";
    $params[':payment_status'] = $payment_status_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(o.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(o.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total 
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.user_id
                    {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get orders
    $query = "SELECT o.*, 
              u.first_name, u.last_name, u.email, u.phone,
              (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
              FROM orders o
              LEFT JOIN users u ON o.user_id = u.user_id
              {$where_clause}
              ORDER BY o.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Orders List Error: " . $e->getMessage());
    $orders = [];
    $total_items = 0;
    $total_pages = 1;
}

function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function getOrderStatusBadge($status) {
    $badges = [
        'pending' => ['label' => 'Chờ xử lý', 'class' => 'warning'],
        'confirmed' => ['label' => 'Đã xác nhận', 'class' => 'info'],
        'processing' => ['label' => 'Đang xử lý', 'class' => 'primary'],
        'shipping' => ['label' => 'Đang giao', 'class' => 'info'],
        'delivered' => ['label' => 'Đã giao', 'class' => 'success'],
        'cancelled' => ['label' => 'Đã hủy', 'class' => 'danger']
    ];
    $badge = $badges[$status] ?? ['label' => $status, 'class' => 'secondary'];
    return "<span class='badge bg-{$badge['class']}'>{$badge['label']}</span>";
}

function getPaymentStatusBadge($status) {
    $badges = [
        'unpaid' => ['label' => 'Chưa thanh toán', 'class' => 'warning'],
        'paid' => ['label' => 'Đã thanh toán', 'class' => 'success'],
        'refunded' => ['label' => 'Đã hoàn tiền', 'class' => 'danger']
    ];
    $badge = $badges[$status] ?? ['label' => $status, 'class' => 'secondary'];
    return "<span class='badge bg-{$badge['class']}'>{$badge['label']}</span>";
}

function getPaymentMethodLabel($method) {
    $methods = [
        'cod' => 'Thanh toán khi nhận hàng',
        'bank_transfer' => 'Chuyển khoản',
        'momo' => 'MoMo',
        'vnpay' => 'VNPay'
    ];
    return $methods[$method] ?? $method;
}

// Get statistics
try {
    $stats = [
        'total' => $db->query("SELECT COUNT(*) as total FROM orders")->fetch(PDO::FETCH_ASSOC)['total'],
        'pending' => $db->query("SELECT COUNT(*) as total FROM orders WHERE order_status IN ('pending', 'confirmed')")->fetch(PDO::FETCH_ASSOC)['total'],
        'today' => $db->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'],
        'total_revenue' => $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0
    ];
} catch (PDOException $e) {
    $stats = ['total' => 0, 'pending' => 0, 'today' => 0, 'total_revenue' => 0];
}

$success_message = '';
$error_message = '';

// Success/Error messages
if (isset($_GET['success'])) {
    $messages = [
        'updated' => 'Đã cập nhật đơn hàng thành công!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'update_failed' => 'Không thể cập nhật đơn hàng. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}
?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
            <p class="stat-label mb-0">Tổng Đơn Hàng</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['pending']); ?></div>
            <p class="stat-label mb-0">Chờ Xử Lý</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-number"><?php echo number_format($stats['today']); ?></div>
            <p class="stat-label mb-0">Hôm Nay</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-gradient-gold">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-number"><?php echo formatCurrency($stats['total_revenue']); ?></div>
            <p class="stat-label mb-0">Tổng Doanh Thu</p>
        </div>
    </div>
</div>

<!-- Action Bar -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Đơn Hàng</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> đơn hàng</p>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-muted fw-semibold">Tìm Kiếm</label>
                <input type="text" 
                       class="form-control" 
                       name="search" 
                       placeholder="Mã đơn, email, tên khách hàng..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Trạng Thái Đơn</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                    <option value="shipping" <?php echo $status_filter === 'shipping' ? 'selected' : ''; ?>>Đang giao</option>
                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Trạng Thái Thanh Toán</label>
                <select name="payment_status" class="form-select">
                    <option value="all" <?php echo $payment_status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="unpaid" <?php echo $payment_status_filter === 'unpaid' ? 'selected' : ''; ?>>Chưa thanh toán</option>
                    <option value="paid" <?php echo $payment_status_filter === 'paid' ? 'selected' : ''; ?>>Đã thanh toán</option>
                    <option value="refunded" <?php echo $payment_status_filter === 'refunded' ? 'selected' : ''; ?>>Đã hoàn tiền</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Từ Ngày</label>
                <input type="date" 
                       class="form-control" 
                       name="date_from" 
                       value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Đến Ngày</label>
                <input type="date" 
                       class="form-control" 
                       name="date_to" 
                       value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            
            <div class="col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-gold">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-sync-alt me-1"></i>Đặt Lại
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($orders) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 120px;">Mã Đơn</th>
                            <th>Khách Hàng</th>
                            <th style="width: 150px;">Tổng Tiền</th>
                            <th style="width: 120px;">Trạng Thái</th>
                            <th style="width: 140px;">Thanh Toán</th>
                            <th style="width: 150px;">Phương Thức</th>
                            <th style="width: 150px;">Ngày Đặt</th>
                            <th style="width: 120px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong class="text-gold"><?php echo htmlspecialchars($order['order_code']); ?></strong>
                                    <br><small class="text-muted"><?php echo $order['item_count']; ?> sản phẩm</small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars(trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? ''))); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($order['email'] ?? ''); ?></small>
                                    <?php if (!empty($order['phone'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($order['phone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="text-gold"><?php echo formatCurrency($order['total_amount']); ?></strong>
                                    <?php if ($order['discount_amount'] > 0): ?>
                                        <br><small class="text-success">-<?php echo formatCurrency($order['discount_amount']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getOrderStatusBadge($order['order_status']); ?></td>
                                <td><?php echo getPaymentStatusBadge($order['payment_status']); ?></td>
                                <td>
                                    <small><?php echo getPaymentMethodLabel($order['payment_method']); ?></small>
                                </td>
                                <td>
                                    <div><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></div>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $order['order_id']; ?>" 
                                       class="btn btn-sm btn-gold">
                                        <i class="fas fa-eye me-1"></i>Xem
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-white border-top">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&payment_status=<?php echo $payment_status_filter; ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&payment_status=<?php echo $payment_status_filter; ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&payment_status=<?php echo $payment_status_filter; ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy đơn hàng nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

