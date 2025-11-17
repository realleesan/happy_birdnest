<?php
/**
 * News Management - List
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Tin Tức';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Tin Tức']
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
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(n.title LIKE :search OR n.excerpt LIKE :search OR n.content LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($category_id > 0) {
    $where_conditions[] = "n.news_category_id = :category_id";
    $params[':category_id'] = $category_id;
}

if ($status_filter === 'published') {
    $where_conditions[] = "n.is_published = 1";
} elseif ($status_filter === 'draft') {
    $where_conditions[] = "n.is_published = 0";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total FROM news n {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get news
    $query = "SELECT n.*, nc.category_name, nc.category_slug
              FROM news n
              LEFT JOIN news_categories nc ON n.news_category_id = nc.news_category_id
              {$where_clause}
              ORDER BY n.published_at DESC, n.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $news_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories for filter
    $categories = $db->query("SELECT * FROM news_categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("News List Error: " . $e->getMessage());
    $news_list = [];
    $categories = [];
    $total_items = 0;
    $total_pages = 1;
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    try {
        // Delete tag relations first
        $db->prepare("DELETE FROM news_tag_relations WHERE news_id = :id")->execute(['id' => $delete_id]);
        // Delete news
        $delete_stmt = $db->prepare("DELETE FROM news WHERE news_id = :id");
        $delete_stmt->execute(['id' => $delete_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete News Error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle toggle published
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    try {
        $toggle_stmt = $db->prepare("UPDATE news SET is_published = NOT is_published WHERE news_id = :id");
        $toggle_stmt->execute(['id' => $toggle_id]);
        header('Location: index.php?success=toggled');
        exit;
    } catch (PDOException $e) {
        error_log("Toggle News Error: " . $e->getMessage());
        header('Location: index.php?error=toggle_failed');
        exit;
    }
}

// Success/Error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa tin tức thành công!',
        'toggled' => 'Đã thay đổi trạng thái xuất bản!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa tin tức. Vui lòng thử lại.',
        'toggle_failed' => 'Không thể thay đổi trạng thái. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y H:i', strtotime($date));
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
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Tin Tức</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> bài viết</p>
    </div>
    <div class="btn-group">
        <a href="tags.php" class="btn btn-outline-secondary">
            <i class="fas fa-tags me-2"></i>Quản Lý Tags
        </a>
        <a href="add.php" class="btn btn-gold">
            <i class="fas fa-plus me-2"></i>Thêm Tin Tức Mới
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
                       placeholder="Tiêu đề, nội dung..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Danh Mục</label>
                <select name="category" class="form-select">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['news_category_id']; ?>" 
                                <?php echo $category_id == $category['news_category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="published" <?php echo $status_filter === 'published' ? 'selected' : ''; ?>>Đã xuất bản</option>
                    <option value="draft" <?php echo $status_filter === 'draft' ? 'selected' : ''; ?>>Bản nháp</option>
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

<!-- News Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($news_list) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 100px;">Ảnh</th>
                            <th>Tiêu Đề</th>
                            <th>Danh Mục</th>
                            <th>Tác Giả</th>
                            <th>Ngày Xuất Bản</th>
                            <th>Lượt Xem</th>
                            <th>Trạng Thái</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news_list as $news): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($news['featured_image'] ?? 'assets/images/placeholder-news.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($news['title']); ?>"
                                         style="width: 80px; height: 60px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($news['title']); ?></div>
                                    <?php if (!empty($news['excerpt'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars(mb_substr($news['excerpt'], 0, 60)) . '...'; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($news['category_name'] ?? 'N/A'); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($news['author_name'] ?? 'Admin'); ?></td>
                                <td><?php echo formatDate($news['published_at']); ?></td>
                                <td>
                                    <i class="fas fa-eye me-1 text-muted"></i>
                                    <?php echo number_format($news['view_count']); ?>
                                </td>
                                <td>
                                    <?php if ($news['is_published']): ?>
                                        <span class="badge bg-success">Đã xuất bản</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Bản nháp</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $news['news_id']; ?>" 
                                           class="btn btn-outline-primary" 
                                           title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle=1&id=<?php echo $news['news_id']; ?>" 
                                           class="btn btn-outline-warning" 
                                           title="<?php echo $news['is_published'] ? 'Chuyển thành bản nháp' : 'Xuất bản'; ?>">
                                            <i class="fas fa-<?php echo $news['is_published'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?delete=1&id=<?php echo $news['news_id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa tin tức này?');">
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
                <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy tin tức nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc hoặc thêm tin tức mới.</p>
                <a href="add.php" class="btn btn-gold mt-3">
                    <i class="fas fa-plus me-2"></i>Thêm Tin Tức Mới
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

