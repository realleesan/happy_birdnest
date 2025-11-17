<?php
/**
 * Products Management - List
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Get database connection
$db = getConnection();

// Handle delete (must be before header output)
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    try {
        $delete_stmt = $db->prepare("DELETE FROM products WHERE product_id = :id");
        $delete_stmt->execute(['id' => $delete_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete Product Error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle toggle active (must be before header output)
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        $toggle_stmt = $db->prepare("UPDATE products SET is_active = NOT is_active WHERE product_id = :id");
        $toggle_stmt->execute(['id' => $toggle_id]);
        header('Location: index.php?success=toggled');
        exit;
    } catch (PDOException $e) {
        error_log("Toggle Product Error: " . $e->getMessage());
        header('Location: index.php?error=toggle_failed');
        exit;
    }
}

// Set page title and breadcrumbs
$page_title = 'Quản Lý Sản Phẩm';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Sản Phẩm']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';

// Pagination
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE :search OR p.sku LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($category_id > 0) {
    $where_conditions[] = "p.category_id = :category_id";
    $params[':category_id'] = $category_id;
}

if ($status_filter === 'active') {
    $where_conditions[] = "p.is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "p.is_active = 0";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total FROM products p {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get products
    $query = "SELECT p.*, c.category_name, 
              (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.category_id
              {$where_clause}
              ORDER BY p.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories for filter
    $categories = $db->query("SELECT * FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Products List Error: " . $e->getMessage());
    $products = [];
    $categories = [];
    $total_items = 0;
    $total_pages = 1;
}

function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

// Success/Error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa sản phẩm thành công!',
        'toggled' => 'Đã thay đổi trạng thái sản phẩm!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa sản phẩm. Vui lòng thử lại.',
        'toggle_failed' => 'Không thể thay đổi trạng thái. Vui lòng thử lại.'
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
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Sản Phẩm</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> sản phẩm</p>
    </div>
    <div class="btn-group">
        <a href="tags.php" class="btn btn-outline-secondary">
            <i class="fas fa-tags me-2"></i>Quản Lý Tags
        </a>
        <a href="add.php" class="btn btn-gold">
            <i class="fas fa-plus me-2"></i>Thêm Sản Phẩm Mới
        </a>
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
                       placeholder="Tên sản phẩm, SKU..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Danh Mục</label>
                <select name="category" class="form-select">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['category_id']; ?>" 
                                <?php echo $category_id == $category['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Đang hoạt động</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($products) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Ảnh</th>
                            <th>Sản Phẩm</th>
                            <th>Danh Mục</th>
                            <th>Giá</th>
                            <th>Tồn Kho</th>
                            <th>Đã Bán</th>
                            <th>Trạng Thái</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($product['primary_image'] ?? 'demo/mockup/yensao.png'); ?>" 
                                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                    <small class="text-muted">SKU: <?php echo htmlspecialchars($product['sku'] ?? 'N/A'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <strong class="text-gold"><?php echo formatCurrency($product['price']); ?></strong>
                                    <?php if ($product['original_price'] > $product['price']): ?>
                                        <br><small class="text-muted text-decoration-line-through">
                                            <?php echo formatCurrency($product['original_price']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($product['stock_quantity'] < 10): ?>
                                        <span class="badge bg-warning"><?php echo $product['stock_quantity']; ?></span>
                                    <?php else: ?>
                                        <?php echo number_format($product['stock_quantity']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo number_format($product['sold_count']); ?></td>
                                <td>
                                    <?php if ($product['is_active']): ?>
                                        <span class="badge bg-success">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Ngừng</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-outline-primary" 
                                           title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle=1&id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-outline-warning" 
                                           title="<?php echo $product['is_active'] ? 'Ngừng hoạt động' : 'Kích hoạt'; ?>">
                                            <i class="fas fa-<?php echo $product['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?delete=1&id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');">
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&status=<?php echo $status_filter; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&status=<?php echo $status_filter; ?>">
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
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&status=<?php echo $status_filter; ?>">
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
                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy sản phẩm nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc hoặc thêm sản phẩm mới.</p>
                <a href="add.php" class="btn btn-gold mt-3">
                    <i class="fas fa-plus me-2"></i>Thêm Sản Phẩm Mới
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

