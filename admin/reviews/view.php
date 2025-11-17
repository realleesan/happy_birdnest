<?php
/**
 * View Review Details
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get review ID
$review_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($review_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get review details
try {
    $stmt = $db->prepare("
        SELECT r.*, 
               p.product_id, p.product_name, p.product_slug,
               u.user_id, u.first_name, u.last_name, u.email as user_email,
               COALESCE(r.reviewer_name, CONCAT(u.first_name, ' ', u.last_name)) as reviewer_name,
               COALESCE(r.reviewer_email, u.email) as reviewer_email
        FROM product_reviews r
        LEFT JOIN products p ON r.product_id = p.product_id
        LEFT JOIN users u ON r.user_id = u.user_id
        WHERE r.review_id = :review_id
    ");
    $stmt->execute(['review_id' => $review_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$review) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("View Review Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle approve/reject/delete (before header output)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        try {
            $product_id = $review['product_id'];
            
            if (empty($product_id)) {
                throw new Exception("Product ID is empty");
            }
            
            $db->beginTransaction();
            
            // Update review status
            $update_stmt = $db->prepare("UPDATE product_reviews SET is_approved = 1 WHERE review_id = :id AND is_approved = 0");
            $update_result = $update_stmt->execute(['id' => $review_id]);
            
            if (!$update_result || $update_stmt->rowCount() === 0) {
                // Already approved or failed
                $db->rollBack();
                $success_message = 'Đánh giá đã được duyệt trước đó!';
            } else {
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
                $product_update->execute([
                    'avg_rating' => round($avg_rating, 2),
                    'review_count' => $review_count,
                    'product_id' => $product_id
                ]);
                
                $db->commit();
                
                $review['is_approved'] = 1;
                $success_message = 'Đã duyệt đánh giá thành công!';
            }
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Approve Review Error: " . $e->getMessage());
            $error_message = 'Không thể duyệt đánh giá. Vui lòng thử lại.';
        }
    } elseif (isset($_POST['reject'])) {
        try {
            $product_id = $review['product_id'];
            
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
            $product_update->execute([
                'avg_rating' => round($avg_rating, 2),
                'review_count' => $review_count,
                'product_id' => $product_id
            ]);
            
            $db->commit();
            
            $review['is_approved'] = 0;
            $success_message = 'Đã từ chối đánh giá!';
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Reject Review Error: " . $e->getMessage());
            $error_message = 'Không thể từ chối đánh giá. Vui lòng thử lại.';
        }
    } elseif (isset($_POST['delete'])) {
        try {
            $product_id = $review['product_id'];
            
            $db->beginTransaction();
            
            // Delete review
            $delete_stmt = $db->prepare("DELETE FROM product_reviews WHERE review_id = :id");
            $delete_stmt->execute(['id' => $review_id]);
            
            // Update product rating average and count
            if (!empty($product_id)) {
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
                
                $product_update = $db->prepare("
                    UPDATE products SET 
                        rating_average = :avg_rating,
                        review_count = :review_count
                    WHERE product_id = :product_id
                ");
                $product_update->execute([
                    'avg_rating' => round($avg_rating, 2),
                    'review_count' => $review_count,
                    'product_id' => $product_id
                ]);
            }
            
            $db->commit();
            
            header('Location: index.php?success=deleted');
            exit;
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Delete Review Error: " . $e->getMessage());
            $error_message = 'Không thể xóa đánh giá. Vui lòng thử lại.';
        }
    }
}

// Set page title and breadcrumbs
$page_title = 'Chi Tiết Đánh Giá';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Đánh Giá'],
    ['url' => 'view.php?id=' . $review_id, 'label' => 'Chi Tiết']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';

function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d/m/Y H:i:s', strtotime($date));
}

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

<div class="row g-4">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- Review Details -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-star me-2 text-warning"></i>Chi Tiết Đánh Giá
                </h5>
            </div>
            <div class="card-body">
                <!-- Product Info -->
                <div class="mb-4 p-3 bg-light rounded">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="mb-1 font-crimson fw-semibold">Sản Phẩm</h6>
                            <a href="<?php echo SITE_URL; ?>/views/products-detail.php?slug=<?php echo htmlspecialchars($review['product_slug']); ?>" 
                               target="_blank"
                               class="text-decoration-none">
                                <?php echo htmlspecialchars($review['product_name']); ?>
                                <i class="fas fa-external-link-alt ms-1 small"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Rating -->
                <div class="mb-4">
                    <h6 class="mb-2 font-crimson fw-semibold">Đánh Giá</h6>
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <span class="fs-3"><?php echo renderStars($review['rating']); ?></span>
                        </div>
                        <div>
                            <span class="fw-bold fs-5"><?php echo $review['rating']; ?>/5</span>
                        </div>
                    </div>
                </div>
                
                <!-- Title -->
                <?php if (!empty($review['title'])): ?>
                    <div class="mb-3">
                        <h6 class="mb-2 font-crimson fw-semibold">Tiêu Đề</h6>
                        <p class="mb-0 fs-5"><?php echo htmlspecialchars($review['title']); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Comment -->
                <?php if (!empty($review['comment'])): ?>
                    <div class="mb-3">
                        <h6 class="mb-2 font-crimson fw-semibold">Nội Dung</h6>
                        <div class="p-3 bg-light rounded">
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Reviewer Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-user me-2"></i>Thông Tin Người Đánh Giá
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Tên:</strong><br>
                    <?php echo htmlspecialchars($review['reviewer_name']); ?>
                </div>
                <div class="mb-3">
                    <strong>Email:</strong><br>
                    <?php echo htmlspecialchars($review['reviewer_email']); ?>
                </div>
                <?php if (!empty($review['user_id'])): ?>
                    <div class="mb-3">
                        <strong>Tài khoản:</strong><br>
                        <a href="<?php echo SITE_URL; ?>/admin/users/view.php?id=<?php echo $review['user_id']; ?>" 
                           class="text-decoration-none">
                            ID: <?php echo $review['user_id']; ?>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if ($review['is_verified_purchase']): ?>
                    <div class="mb-3">
                        <span class="badge bg-success">
                            <i class="fas fa-check-circle me-1"></i>Đã mua hàng
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Review Meta -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-info-circle me-2"></i>Thông Tin
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Trạng Thái:</strong><br>
                    <?php if ($review['is_approved']): ?>
                        <span class="badge bg-success">Đã duyệt</span>
                    <?php else: ?>
                        <span class="badge bg-warning">Chờ duyệt</span>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <strong>Ngày Tạo:</strong><br>
                    <?php echo formatDate($review['created_at']); ?>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-cog me-2"></i>Thao Tác
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="mb-2">
                    <?php if (!$review['is_approved']): ?>
                        <button type="submit" name="approve" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-check me-2"></i>Duyệt Đánh Giá
                        </button>
                    <?php else: ?>
                        <button type="submit" name="reject" class="btn btn-warning w-100 mb-2">
                            <i class="fas fa-times me-2"></i>Từ Chối
                        </button>
                    <?php endif; ?>
                </form>
                
                <form method="POST" action="" onsubmit="return confirm('Bạn có chắc chắn muốn xóa đánh giá này?');">
                    <button type="submit" name="delete" class="btn btn-danger w-100 mb-2">
                        <i class="fas fa-trash me-2"></i>Xóa Đánh Giá
                    </button>
                </form>
                
                <a href="index.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left me-2"></i>Quay Lại
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

