<?php
/**
 * Categories Management - List
 * Happy Bird's Nest - Admin Panel
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Get database connection
$db = getConnection();

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    try {
        // Check if category has products
        $check_stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id");
        $check_stmt->execute(['id' => $delete_id]);
        $has_products = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        if ($has_products) {
            header('Location: index.php?error=has_products');
            exit;
        }
        
        // Check if category has subcategories
        $check_sub_stmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE parent_id = :id");
        $check_sub_stmt->execute(['id' => $delete_id]);
        $has_subcategories = $check_sub_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
        
        if ($has_subcategories) {
            header('Location: index.php?error=has_subcategories');
            exit;
        }
        
        $delete_stmt = $db->prepare("DELETE FROM categories WHERE category_id = :id");
        $delete_stmt->execute(['id' => $delete_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete Category Error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle toggle active
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        $toggle_stmt = $db->prepare("UPDATE categories SET is_active = NOT is_active WHERE category_id = :id");
        $toggle_stmt->execute(['id' => $toggle_id]);
        header('Location: index.php?success=toggled');
        exit;
    } catch (PDOException $e) {
        error_log("Toggle Category Error: " . $e->getMessage());
        header('Location: index.php?error=toggle_failed');
        exit;
    }
}

$page_title = 'Quản Lý Danh Mục';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Danh Mục']
];

require_once __DIR__ . '/../includes/header.php';

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(category_name LIKE :search OR category_slug LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($status_filter === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "is_active = 0";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get categories
try {
    $query = "SELECT c.*, 
              (SELECT COUNT(*) FROM products WHERE category_id = c.category_id) as product_count,
              (SELECT category_name FROM categories WHERE category_id = c.parent_id) as parent_name
              FROM categories c
              {$where_clause}
              ORDER BY display_order ASC, category_name ASC";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM categories {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch (PDOException $e) {
    error_log("Categories List Error: " . $e->getMessage());
    $categories = [];
    $total_items = 0;
}

$success_message = '';
$error_message = '';

// Success/Error messages
if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa danh mục thành công!',
        'toggled' => 'Đã thay đổi trạng thái danh mục!',
        'created' => 'Đã tạo danh mục mới thành công!',
        'updated' => 'Đã cập nhật danh mục thành công!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa danh mục. Vui lòng thử lại.',
        'toggle_failed' => 'Không thể thay đổi trạng thái. Vui lòng thử lại.',
        'has_products' => 'Không thể xóa danh mục vì có sản phẩm đang sử dụng danh mục này.',
        'has_subcategories' => 'Không thể xóa danh mục vì có danh mục con. Vui lòng xóa hoặc di chuyển danh mục con trước.'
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

<!-- Action Bar -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Danh Mục</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> danh mục</p>
    </div>
    <a href="add.php" class="btn btn-gold">
        <i class="fas fa-plus me-2"></i>Thêm Danh Mục Mới
    </a>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-8">
                <label class="form-label small text-muted fw-semibold">Tìm Kiếm</label>
                <input type="text" 
                       class="form-control" 
                       name="search" 
                       placeholder="Tên danh mục, slug..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Đang hoạt động</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                </select>
            </div>
            
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Categories Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($categories) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Ảnh</th>
                            <th>Danh Mục</th>
                            <th>Danh Mục Cha</th>
                            <th>Slug</th>
                            <th style="width: 100px;">Thứ Tự</th>
                            <th style="width: 100px;">Sản Phẩm</th>
                            <th>Trạng Thái</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($category['image_url'])): ?>
                                        <?php 
                                        // Fix image URL for display
                                        $img_url = $category['image_url'];
                                        if (preg_match('/^https?:\/\//', $img_url)) {
                                            // Full URL, use as is
                                        } elseif (strpos($img_url, '/') === 0) {
                                            // Already absolute path
                                        } else {
                                            $img_url = '/' . ltrim($img_url, '/');
                                        }
                                        
                                        // For localhost, might need full path
                                        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                            if (strpos($img_url, '/Happy_BirdNest/') === false && strpos($img_url, '/uploads/') !== false) {
                                                $img_url = '/Happy_BirdNest' . $img_url;
                                            }
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                             alt="<?php echo htmlspecialchars($category['category_name']); ?>"
                                             style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px; background: #f0f0f0;"
                                             onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center" 
                                             style="width: 60px; height: 60px; border-radius: 4px;">
                                            <i class="fas fa-folder text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($category['category_name']); ?></div>
                                    <?php if (!empty($category['description'])): ?>
                                        <small class="text-muted"><?php echo mb_substr(htmlspecialchars($category['description']), 0, 50); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($category['parent_id']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($category['parent_name'] ?? 'N/A'); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code class="small"><?php echo htmlspecialchars($category['category_slug']); ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $category['display_order']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo number_format($category['product_count']); ?></span>
                                </td>
                                <td>
                                    <?php if ($category['is_active']): ?>
                                        <span class="badge bg-success">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Ngừng</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $category['category_id']; ?>" 
                                           class="btn btn-outline-primary" 
                                           title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle=1&id=<?php echo $category['category_id']; ?>" 
                                           class="btn btn-outline-warning" 
                                           title="<?php echo $category['is_active'] ? 'Ngừng hoạt động' : 'Kích hoạt'; ?>">
                                            <i class="fas fa-<?php echo $category['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?delete=1&id=<?php echo $category['category_id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy danh mục nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc hoặc thêm danh mục mới.</p>
                <a href="add.php" class="btn btn-gold mt-3">
                    <i class="fas fa-plus me-2"></i>Thêm Danh Mục Mới
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

