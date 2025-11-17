<?php
/**
 * Coupons Management - List
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Mã Giảm Giá';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Mã Giảm Giá']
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

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(c.coupon_code LIKE :search OR c.coupon_name LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($status_filter === 'active') {
    $where_conditions[] = "c.is_active = 1 AND (c.valid_to IS NULL OR c.valid_to >= NOW()) AND (c.usage_limit IS NULL OR c.usage_count < c.usage_limit)";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "(c.is_active = 0 OR (c.valid_to IS NOT NULL AND c.valid_to < NOW()) OR (c.usage_limit IS NOT NULL AND c.usage_count >= c.usage_limit))";
} elseif ($status_filter === 'expired') {
    $where_conditions[] = "(c.valid_to IS NOT NULL AND c.valid_to < NOW())";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total FROM coupons c {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get coupons
    $query = "SELECT c.*,
              (SELECT COUNT(*) FROM orders WHERE coupon_code = c.coupon_code) as total_used
              FROM coupons c
              {$where_clause}
              ORDER BY c.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Coupons List Error: " . $e->getMessage());
    $coupons = [];
    $total_items = 0;
    $total_pages = 1;
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    try {
        $delete_stmt = $db->prepare("DELETE FROM coupons WHERE coupon_id = :id");
        $delete_stmt->execute(['id' => $delete_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete Coupon Error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle toggle active
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        $toggle_stmt = $db->prepare("UPDATE coupons SET is_active = NOT is_active WHERE coupon_id = :id");
        $toggle_stmt->execute(['id' => $toggle_id]);
        header('Location: index.php?success=toggled');
        exit;
    } catch (PDOException $e) {
        error_log("Toggle Coupon Error: " . $e->getMessage());
        header('Location: index.php?error=toggle_failed');
        exit;
    }
}

// Success/Error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa mã giảm giá thành công!',
        'toggled' => 'Đã thay đổi trạng thái mã giảm giá!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa mã giảm giá. Vui lòng thử lại.',
        'toggle_failed' => 'Không thể thay đổi trạng thái. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

function formatDate($date) {
    if (empty($date)) return 'Không giới hạn';
    return date('d/m/Y H:i', strtotime($date));
}

function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function getCouponStatus($coupon) {
    $now = time();
    
    if (!$coupon['is_active']) {
        return '<span class="badge bg-secondary">Ngừng hoạt động</span>';
    }
    
    if (!empty($coupon['valid_to']) && strtotime($coupon['valid_to']) < $now) {
        return '<span class="badge bg-danger">Đã hết hạn</span>';
    }
    
    if (!empty($coupon['usage_limit']) && $coupon['usage_count'] >= $coupon['usage_limit']) {
        return '<span class="badge bg-warning">Đã hết lượt</span>';
    }
    
    if (!empty($coupon['valid_from']) && strtotime($coupon['valid_from']) > $now) {
        return '<span class="badge bg-info">Chưa bắt đầu</span>';
    }
    
    return '<span class="badge bg-success">Đang hoạt động</span>';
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

<!-- Action Bar -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Mã Giảm Giá</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> mã giảm giá</p>
    </div>
    <a href="add.php" class="btn btn-gold">
        <i class="fas fa-plus me-2"></i>Thêm Mã Giảm Giá Mới
    </a>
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
                       placeholder="Mã code, tên mã giảm giá..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Đang hoạt động</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                    <option value="expired" <?php echo $status_filter === 'expired' ? 'selected' : ''; ?>>Đã hết hạn</option>
                </select>
            </div>
            
            <div class="col-md-5 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100 me-2">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Coupons Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($coupons) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Mã Code</th>
                            <th>Tên Mã</th>
                            <th>Loại Giảm Giá</th>
                            <th>Giá Trị</th>
                            <th>Đơn Tối Thiểu</th>
                            <th>Sử Dụng</th>
                            <th>Thời Hạn</th>
                            <th>Trạng Thái</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $coupon): ?>
                            <tr>
                                <td>
                                    <strong class="text-gold"><?php echo htmlspecialchars($coupon['coupon_code']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($coupon['coupon_name']); ?></td>
                                <td>
                                    <?php if ($coupon['discount_type'] === 'percentage'): ?>
                                        <span class="badge bg-info">%</span> Phần trăm
                                    <?php else: ?>
                                        <span class="badge bg-warning">₫</span> Số tiền cố định
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($coupon['discount_type'] === 'percentage'): ?>
                                        <strong><?php echo number_format($coupon['discount_value'], 0); ?>%</strong>
                                    <?php else: ?>
                                        <strong class="text-gold"><?php echo formatCurrency($coupon['discount_value']); ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($coupon['min_order_amount'] > 0): ?>
                                        <?php echo formatCurrency($coupon['min_order_amount']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Không có</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo number_format($coupon['usage_count'] ?? 0); ?>
                                    <?php if (!empty($coupon['usage_limit'])): ?>
                                        / <?php echo number_format($coupon['usage_limit']); ?>
                                    <?php else: ?>
                                        / <span class="text-muted">∞</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <?php if (!empty($coupon['valid_from'])): ?>
                                            Từ: <?php echo formatDate($coupon['valid_from']); ?><br>
                                        <?php endif; ?>
                                        <?php if (!empty($coupon['valid_to'])): ?>
                                            Đến: <?php echo formatDate($coupon['valid_to']); ?>
                                        <?php else: ?>
                                            Không hết hạn
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td><?php echo getCouponStatus($coupon); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $coupon['coupon_id']; ?>" 
                                           class="btn btn-outline-primary" 
                                           title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle=1&id=<?php echo $coupon['coupon_id']; ?>" 
                                           class="btn btn-outline-warning" 
                                           title="<?php echo $coupon['is_active'] ? 'Ngừng hoạt động' : 'Kích hoạt'; ?>">
                                            <i class="fas fa-<?php echo $coupon['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?delete=1&id=<?php echo $coupon['coupon_id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa mã giảm giá này?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">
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
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">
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
                <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy mã giảm giá nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc hoặc thêm mã giảm giá mới.</p>
                <a href="add.php" class="btn btn-gold mt-3">
                    <i class="fas fa-plus me-2"></i>Thêm Mã Giảm Giá Mới
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

