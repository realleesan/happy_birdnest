<?php
/**
 * Users Management - List
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Người Dùng';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Người Dùng']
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
$level_filter = isset($_GET['level']) ? $_GET['level'] : 'all';
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(u.email LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search OR u.phone LIKE :search OR COALESCE(u.username, '') LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($status_filter === 'active') {
    $where_conditions[] = "u.is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "u.is_active = 0";
}

if ($level_filter !== 'all') {
    $where_conditions[] = "u.user_level = :level";
    $params[':level'] = $level_filter;
}

if ($role_filter !== 'all') {
    // Check if role column exists
    $where_conditions[] = "COALESCE(u.role, 'user') = :role";
    $params[':role'] = $role_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total FROM users u {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get users
    $query = "SELECT u.*, 
              COALESCE(u.role, 'user') as role,
              COALESCE(u.username, u.email) as username,
              (SELECT COUNT(*) FROM orders WHERE user_id = u.user_id) as total_orders,
              (SELECT SUM(total_amount) FROM orders WHERE user_id = u.user_id AND payment_status = 'paid') as total_spent
              FROM users u
              {$where_clause}
              ORDER BY u.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Users List Error: " . $e->getMessage());
    $users = [];
    $total_items = 0;
    $total_pages = 1;
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    // Prevent deleting admin accounts
    try {
        $check_stmt = $db->prepare("SELECT COALESCE(role, 'user') as role FROM users WHERE user_id = :id");
        $check_stmt->execute(['id' => $delete_id]);
        $user_role = $check_stmt->fetch(PDO::FETCH_ASSOC)['role'];
        
        if (in_array(strtolower($user_role), ['admin', 'super_admin'])) {
            header('Location: index.php?error=cannot_delete_admin');
            exit;
        }
        
        $delete_stmt = $db->prepare("DELETE FROM users WHERE user_id = :id");
        $delete_stmt->execute(['id' => $delete_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete User Error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle toggle active
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        // Prevent deactivating admin accounts
        $check_stmt = $db->prepare("SELECT COALESCE(role, 'user') as role FROM users WHERE user_id = :id");
        $check_stmt->execute(['id' => $toggle_id]);
        $user_role = $check_stmt->fetch(PDO::FETCH_ASSOC)['role'];
        
        if (in_array(strtolower($user_role), ['admin', 'super_admin']) && $_SESSION['admin_role'] !== 'super_admin') {
            header('Location: index.php?error=cannot_modify_admin');
            exit;
        }
        
        $toggle_stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = :id");
        $toggle_stmt->execute(['id' => $toggle_id]);
        header('Location: index.php?success=toggled');
        exit;
    } catch (PDOException $e) {
        error_log("Toggle User Error: " . $e->getMessage());
        header('Location: index.php?error=toggle_failed');
        exit;
    }
}

// Success/Error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa người dùng thành công!',
        'toggled' => 'Đã thay đổi trạng thái người dùng!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa người dùng. Vui lòng thử lại.',
        'toggle_failed' => 'Không thể thay đổi trạng thái. Vui lòng thử lại.',
        'cannot_delete_admin' => 'Không thể xóa tài khoản quản trị viên!',
        'cannot_modify_admin' => 'Bạn không có quyền thay đổi tài khoản quản trị viên!'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y H:i', strtotime($date));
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
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Người Dùng</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> người dùng</p>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Tìm Kiếm</label>
                <input type="text" 
                       class="form-control" 
                       name="search" 
                       placeholder="Email, tên, SĐT..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Đang hoạt động</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Cấp Độ</label>
                <select name="level" class="form-select">
                    <option value="all" <?php echo $level_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="bronze" <?php echo $level_filter === 'bronze' ? 'selected' : ''; ?>>Đồng</option>
                    <option value="silver" <?php echo $level_filter === 'silver' ? 'selected' : ''; ?>>Bạc</option>
                    <option value="gold" <?php echo $level_filter === 'gold' ? 'selected' : ''; ?>>Vàng</option>
                    <option value="platinum" <?php echo $level_filter === 'platinum' ? 'selected' : ''; ?>>Bạch Kim</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Vai Trò</label>
                <select name="role" class="form-select">
                    <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>Người dùng</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Quản trị</option>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end">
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

<!-- Users Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($users) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Người Dùng</th>
                            <th>Email</th>
                            <th>SĐT</th>
                            <th>Cấp Độ</th>
                            <th>Điểm Tích Lũy</th>
                            <th>Đơn Hàng</th>
                            <th>Tổng Chi Tiêu</th>
                            <th>Vai Trò</th>
                            <th>Trạng Thái</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($user['avatar_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" 
                                                 alt="Avatar" 
                                                 style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; margin-right: 10px;">
                                        <?php else: ?>
                                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                <td><?php echo getLevelBadge($user['user_level']); ?></td>
                                <td>
                                    <span class="fw-semibold"><?php echo number_format($user['loyalty_points'] ?? 0); ?></span>
                                </td>
                                <td><?php echo number_format($user['total_orders'] ?? 0); ?></td>
                                <td><?php echo formatCurrency($user['total_spent'] ?? 0); ?></td>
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
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Ngừng</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-outline-info" 
                                           title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-outline-primary" 
                                           title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle=1&id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-outline-warning" 
                                           title="<?php echo $user['is_active'] ? 'Ngừng hoạt động' : 'Kích hoạt'; ?>">
                                            <i class="fas fa-<?php echo $user['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <?php if (!in_array(strtolower($user['role']), ['admin', 'super_admin'])): ?>
                                            <a href="?delete=1&id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-outline-danger" 
                                               title="Xóa"
                                               onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng này?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&level=<?php echo $level_filter; ?>&role=<?php echo $role_filter; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&level=<?php echo $level_filter; ?>&role=<?php echo $role_filter; ?>">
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
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&level=<?php echo $level_filter; ?>&role=<?php echo $role_filter; ?>">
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
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy người dùng nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

