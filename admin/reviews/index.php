<?php
/**
 * Reviews Management - List
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Get database connection
$db = getConnection();

// Pagination
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$product_id = isset($_GET['product']) ? (int)$_GET['product'] : 0;
$rating_filter = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(r.title LIKE :search OR r.comment LIKE :search OR p.product_name LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($product_id > 0) {
    $where_conditions[] = "r.product_id = :product_id";
    $params[':product_id'] = $product_id;
}

if ($rating_filter > 0) {
    $where_conditions[] = "r.rating = :rating";
    $params[':rating'] = $rating_filter;
}

if ($status_filter === 'pending') {
    $where_conditions[] = "r.is_approved = 0";
} elseif ($status_filter === 'approved') {
    $where_conditions[] = "r.is_approved = 1";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
try {
    $count_query = "SELECT COUNT(*) as total 
                    FROM product_reviews r
                    LEFT JOIN products p ON r.product_id = p.product_id
                    {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get reviews
    $query = "SELECT r.*, 
              p.product_name, p.product_slug,
              u.first_name, u.last_name, u.email,
              COALESCE(r.reviewer_name, CONCAT(u.first_name, ' ', u.last_name)) as reviewer_name,
              COALESCE(r.reviewer_email, u.email) as reviewer_email
              FROM product_reviews r
              LEFT JOIN products p ON r.product_id = p.product_id
              LEFT JOIN users u ON r.user_id = u.user_id
              {$where_clause}
              ORDER BY r.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get products for filter
    $products = $db->query("SELECT product_id, product_name FROM products ORDER BY product_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get pending reviews count for badge
    $pending_count = $db->query("SELECT COUNT(*) as count FROM product_reviews WHERE is_approved = 0")->fetch(PDO::FETCH_ASSOC)['count'];
    
} catch (PDOException $e) {
    error_log("Reviews List Error: " . $e->getMessage());
    $reviews = [];
    $products = [];
    $total_items = 0;
    $total_pages = 1;
    $pending_count = 0;
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    try {
        // Get product_id before deleting
        $review_stmt = $db->prepare("SELECT product_id FROM product_reviews WHERE review_id = :id");
        $review_stmt->execute(['id' => $delete_id]);
        $review_data = $review_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$review_data) {
            throw new Exception("Review not found");
        }
        
        $product_id = $review_data['product_id'];
        
        $db->beginTransaction();
        
        // Delete review
        $delete_stmt = $db->prepare("DELETE FROM product_reviews WHERE review_id = :id");
        $delete_result = $delete_stmt->execute(['id' => $delete_id]);
        
        if (!$delete_result) {
            throw new Exception("Failed to delete review");
        }
        
        // Update product rating average and count
        if (!empty($product_id)) {
            // Calculate new rating average and count
            $rating_stmt = $db->prepare("
                SELECT 
                    AVG(rating) as avg_rating,
                    COUNT(*) as review_count
                FROM product_reviews 
                WHERE product_id = :product_id AND is_approved = 1
            ");
            $rating_stmt->execute(['product_id' => $product_id]);
            $rating_data = $rating_stmt->fetch(PDO::FETCH_ASSOC);
            
            $avg_rating = $rating_data['avg_rating'] ?? 0.00;
            $review_count = $rating_data['review_count'] ?? 0;
            
            // Update product rating average and count
            $product_update = $db->prepare("
                UPDATE products SET 
                    rating_average = :avg_rating,
                    review_count = :review_count
                WHERE product_id = :product_id
            ");
            $product_result = $product_update->execute([
                'avg_rating' => round($avg_rating, 2),
                'review_count' => $review_count,
                'product_id' => $product_id
            ]);
            
            if (!$product_result) {
                throw new Exception("Failed to update product rating");
            }
        }
        
        $db->commit();
        header('Location: index.php?success=deleted');
        exit;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Delete Review Error: " . $e->getMessage() . " | Review ID: " . $delete_id);
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

// Handle approve/reject
if (isset($_GET['approve']) && isset($_GET['id'])) {
    $review_id = (int)$_GET['id'];
    try {
        // Get product_id and current status before updating (to ensure it exists)
        $review_stmt = $db->prepare("SELECT product_id, rating, is_approved FROM product_reviews WHERE review_id = :id");
        $review_stmt->execute(['id' => $review_id]);
        $review_data = $review_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$review_data) {
            throw new Exception("Review not found");
        }
        
        // Check if already approved
        if ($review_data['is_approved'] == 1) {
            // Already approved, just redirect with success
            header('Location: index.php?success=approved');
            exit;
        }
        
        $product_id = $review_data['product_id'];
        
        if (empty($product_id)) {
            throw new Exception("Product ID is empty");
        }
        
        $db->beginTransaction();
        
        // Update review status
        $update_stmt = $db->prepare("UPDATE product_reviews SET is_approved = 1 WHERE review_id = :id AND is_approved = 0");
        $update_result = $update_stmt->execute(['id' => $review_id]);
        
        if (!$update_result) {
            $error_info = $update_stmt->errorInfo();
            throw new Exception("Failed to update review status: " . ($error_info[2] ?? 'Unknown error'));
        }
        
        // Check if any row was actually updated
        if ($update_stmt->rowCount() === 0) {
            // No rows updated, might have been approved by another process
            $db->rollBack();
            header('Location: index.php?success=approved');
            exit;
        }
        
        // Calculate new rating average and count
        $rating_stmt = $db->prepare("
            SELECT 
                AVG(rating) as avg_rating,
                COUNT(*) as review_count
            FROM product_reviews 
            WHERE product_id = :product_id AND is_approved = 1
        ");
        $rating_stmt->execute(['product_id' => $product_id]);
        $rating_data = $rating_stmt->fetch(PDO::FETCH_ASSOC);
        
        $avg_rating = $rating_data['avg_rating'] ?? 0.00;
        $review_count = $rating_data['review_count'] ?? 0;
        
        // Update product rating average and count
        $product_update = $db->prepare("
            UPDATE products SET 
                rating_average = :avg_rating,
                review_count = :review_count
            WHERE product_id = :product_id
        ");
        $product_result = $product_update->execute([
            'avg_rating' => round($avg_rating, 2),
            'review_count' => $review_count,
            'product_id' => $product_id
        ]);
        
        if (!$product_result) {
            throw new Exception("Failed to update product rating");
        }
        
        $db->commit();
        header('Location: index.php?success=approved');
        exit;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Approve Review Error: " . $e->getMessage() . " | Review ID: " . $review_id);
        header('Location: index.php?error=approve_failed');
        exit;
    }
}

if (isset($_GET['reject']) && isset($_GET['id'])) {
    $review_id = (int)$_GET['id'];
    try {
        // Get product_id before updating (to ensure it exists)
        $review_stmt = $db->prepare("SELECT product_id, rating FROM product_reviews WHERE review_id = :id");
        $review_stmt->execute(['id' => $review_id]);
        $review_data = $review_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$review_data) {
            throw new Exception("Review not found");
        }
        
        $product_id = $review_data['product_id'];
        
        if (empty($product_id)) {
            throw new Exception("Product ID is empty");
        }
        
        $db->beginTransaction();
        
        // Update review status
        $update_stmt = $db->prepare("UPDATE product_reviews SET is_approved = 0 WHERE review_id = :id");
        $update_result = $update_stmt->execute(['id' => $review_id]);
        
        if (!$update_result) {
            throw new Exception("Failed to update review status");
        }
        
        // Calculate new rating average and count
        $rating_stmt = $db->prepare("
            SELECT 
                AVG(rating) as avg_rating,
                COUNT(*) as review_count
            FROM product_reviews 
            WHERE product_id = :product_id AND is_approved = 1
        ");
        $rating_stmt->execute(['product_id' => $product_id]);
        $rating_data = $rating_stmt->fetch(PDO::FETCH_ASSOC);
        
        $avg_rating = $rating_data['avg_rating'] ?? 0.00;
        $review_count = $rating_data['review_count'] ?? 0;
        
        // Update product rating average and count
        $product_update = $db->prepare("
            UPDATE products SET 
                rating_average = :avg_rating,
                review_count = :review_count
            WHERE product_id = :product_id
        ");
        $product_result = $product_update->execute([
            'avg_rating' => round($avg_rating, 2),
            'review_count' => $review_count,
            'product_id' => $product_id
        ]);
        
        if (!$product_result) {
            throw new Exception("Failed to update product rating");
        }
        
        $db->commit();
        header('Location: index.php?success=rejected');
        exit;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Reject Review Error: " . $e->getMessage() . " | Review ID: " . $review_id);
        header('Location: index.php?error=reject_failed');
        exit;
    }
}

// Success/Error messages
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa đánh giá thành công!',
        'approved' => 'Đã duyệt đánh giá thành công!',
        'rejected' => 'Đã từ chối đánh giá!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa đánh giá. Vui lòng thử lại.',
        'approve_failed' => 'Không thể duyệt đánh giá. Vui lòng thử lại.',
        'reject_failed' => 'Không thể từ chối đánh giá. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y H:i', strtotime($date));
}

// Set page title and breadcrumbs
$page_title = 'Quản Lý Đánh Giá';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Đánh Giá']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';

function renderStars($rating) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $html .= '<i class="fas fa-star text-warning"></i>';
        } else {
            $html .= '<i class="far fa-star text-muted"></i>';
        }
    }
    return $html;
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
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Đánh Giá</h2>
        <p class="text-muted mb-0">
            Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> đánh giá
            <?php if ($pending_count > 0): ?>
                | <span class="text-warning"><strong><?php echo $pending_count; ?></strong> chờ duyệt</span>
            <?php endif; ?>
        </p>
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
                       placeholder="Tiêu đề, nội dung, sản phẩm..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Sản Phẩm</label>
                <select name="product" class="form-select">
                    <option value="0">Tất cả sản phẩm</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['product_id']; ?>" 
                                <?php echo $product_id == $product['product_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['product_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Đánh Giá</label>
                <select name="rating" class="form-select">
                    <option value="0">Tất cả</option>
                    <option value="5" <?php echo $rating_filter == 5 ? 'selected' : ''; ?>>5 sao</option>
                    <option value="4" <?php echo $rating_filter == 4 ? 'selected' : ''; ?>>4 sao</option>
                    <option value="3" <?php echo $rating_filter == 3 ? 'selected' : ''; ?>>3 sao</option>
                    <option value="2" <?php echo $rating_filter == 2 ? 'selected' : ''; ?>>2 sao</option>
                    <option value="1" <?php echo $rating_filter == 1 ? 'selected' : ''; ?>>1 sao</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Chờ duyệt</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Đã duyệt</option>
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

<!-- Reviews Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($reviews) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Sản Phẩm</th>
                            <th>Người Đánh Giá</th>
                            <th>Đánh Giá</th>
                            <th>Tiêu Đề</th>
                            <th>Ngày Tạo</th>
                            <th>Trạng Thái</th>
                            <th style="width: 200px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $index => $review): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td>
                                    <div class="fw-semibold">
                                        <a href="<?php echo SITE_URL; ?>/views/products-detail.php?slug=<?php echo htmlspecialchars($review['product_slug']); ?>" 
                                           target="_blank"
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($review['product_name'] ?? 'N/A'); ?>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($review['reviewer_name'] ?? 'N/A'); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($review['reviewer_email'] ?? ''); ?></small>
                                    <?php if ($review['is_verified_purchase']): ?>
                                        <br><span class="badge bg-success small">Đã mua</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="me-2"><?php echo renderStars($review['rating']); ?></span>
                                        <span class="fw-semibold"><?php echo $review['rating']; ?>/5</span>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($review['title'])): ?>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($review['title']); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($review['comment'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars(mb_substr($review['comment'], 0, 80)) . (mb_strlen($review['comment']) > 80 ? '...' : ''); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($review['created_at']); ?></td>
                                <td>
                                    <?php if ($review['is_approved']): ?>
                                        <span class="badge bg-success">Đã duyệt</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Chờ duyệt</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?php echo $review['review_id']; ?>" 
                                           class="btn btn-outline-info" 
                                           title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (!$review['is_approved']): ?>
                                            <a href="?approve=1&id=<?php echo $review['review_id']; ?>" 
                                               class="btn btn-outline-success" 
                                               title="Duyệt">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?reject=1&id=<?php echo $review['review_id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Từ chối"
                                               onclick="return confirm('Bạn có chắc chắn muốn từ chối đánh giá này?');">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?reject=1&id=<?php echo $review['review_id']; ?>" 
                                               class="btn btn-outline-warning" 
                                               title="Hủy duyệt"
                                               onclick="return confirm('Bạn có chắc chắn muốn hủy duyệt đánh giá này?');">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=1&id=<?php echo $review['review_id']; ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa đánh giá này?');">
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
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&product=<?php echo $product_id; ?>&rating=<?php echo $rating_filter; ?>&status=<?php echo $status_filter; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&product=<?php echo $product_id; ?>&rating=<?php echo $rating_filter; ?>&status=<?php echo $status_filter; ?>">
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
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&product=<?php echo $product_id; ?>&rating=<?php echo $rating_filter; ?>&status=<?php echo $status_filter; ?>">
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
                <i class="fas fa-star fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy đánh giá nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

