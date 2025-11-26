<?php
// Include authentication functions
require_once __DIR__ . '/auth.php';

// Require login
requireLogin();

// Get current user data
$user = getCurrentUser();
if (!$user) {
    header('Location: login.php');
    exit();
}

// Database connection
$pdo = getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'remove':
                    if (empty($_POST['product_id'])) {
                        throw new Exception("Thiếu ID sản phẩm cần xóa.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                    $stmt->execute([$user['user_id'], $_POST['product_id']]);
                    
                    $_SESSION['success_message'] = 'Đã xóa sản phẩm khỏi danh sách yêu thích!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                    
                case 'clear_all':
                    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?");
                    $stmt->execute([$user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã xóa tất cả sản phẩm khỏi danh sách yêu thích!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Set page title
$page_title = 'Danh Sách Yêu Thích';
$current_page = 'Danh Sách Yêu Thích';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Get user's wishlist products
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("
        SELECT w.*, p.*, 
               c.category_name,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image,
               (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as average_rating,
               (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as review_count
        FROM wishlist w
        JOIN products p ON w.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE w.user_id = ? AND p.is_active = 1
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$user['user_id']]);
    $wishlist_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching wishlist products: " . $e->getMessage());
    $wishlist_products = [];
}
?>

<?php if (isset($error_message)): ?>
    <div class="container mt-4">
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="container mt-4">
        <div class="alert alert-success">
            <?php 
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
        </div>
    </div>
<?php endif; ?>

<!-- Wishlist Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $active_page = 'wishlist';
            include __DIR__ . '/../includes/components/sidebar-account.php'; 
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-heart text-danger me-2"></i>
                            Danh sách yêu thích
                            <span class="badge bg-gold text-white ms-2"><?= count($wishlist_products) ?></span>
                        </h5>
                        <?php if (!empty($wishlist_products)): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#clearAllModal">
                                    <i class="fas fa-trash-alt me-1"></i>Xóa tất cả
                                </button>
                                <?php require_once __DIR__ . '/../includes/config.php'; ?>
                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-gold btn-sm">
                                    <i class="fas fa-shopping-bag me-1"></i>Tiếp tục mua sắm
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($wishlist_products)): ?>
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-heart-broken fa-4x text-muted mb-3"></i>
                                </div>
                                <h5 class="font-crimson mb-3">Danh sách yêu thích trống</h5>
                                <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong danh sách yêu thích</p>
                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-gold">
                                    <i class="fas fa-shopping-bag me-2"></i>Khám phá sản phẩm
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($wishlist_products as $product): ?>
                                    <div class="col-lg-4 col-md-6">
                                        <div class="card h-100 border-0 shadow-sm product-card">
                                            <div class="position-relative">
                                                <img src="<?= htmlspecialchars($product['main_image'] ?? '../assets/images/placeholder.jpg') ?>" 
                                                     alt="<?= htmlspecialchars($product['product_name']) ?>" 
                                                     class="card-img-top" 
                                                     style="height: 250px; object-fit: cover;">
                                                
                                                <!-- Remove from wishlist button -->
                                                <button class="btn btn-danger btn-sm rounded-circle position-absolute top-0 end-0 m-2 wishlist-remove-btn" 
                                                        data-product-id="<?= $product['product_id'] ?>"
                                                        title="Xóa khỏi yêu thích">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                
                                                <!-- Badge -->
                                                <?php if (!empty($product['badge'])): ?>
                                                    <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2">
                                                        <?= htmlspecialchars($product['badge']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="card-body d-flex flex-column">
                                                <div class="mb-2">
                                                    <span class="text-muted small"><?= htmlspecialchars($product['category_name'] ?? '') ?></span>
                                                </div>
                                                
                                                <h6 class="card-title font-crimson fw-semibold mb-2">
                                                    <a href="<?php echo SITE_URL; ?>/products/<?= $product['product_id'] ?>" 
                                                       class="text-decoration-none text-dark">
                                                        <?= htmlspecialchars($product['product_name']) ?>
                                                    </a>
                                                </h6>
                                                
                                                <!-- Rating -->
                                                <?php if ($product['review_count'] > 0): ?>
                                                    <div class="d-flex align-items-center mb-2">
                                                        <div class="rating-stars me-2">
                                                            <?php
                                                            $rating = round($product['average_rating'] ?? 0);
                                                            for ($i = 1; $i <= 5; $i++):
                                                                if ($i <= $rating) {
                                                                    echo '<i class="fas fa-star text-warning"></i>';
                                                                } else {
                                                                    echo '<i class="far fa-star text-warning"></i>';
                                                                }
                                                            endfor;
                                                            ?>
                                                        </div>
                                                        <span class="text-muted small">
                                                            (<?= number_format($product['review_count']) ?>)
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Price -->
                                                <div class="mb-3">
                                                    <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                                                        <div class="d-flex align-items-center">
                                                            <span class="h6 text-gold fw-bold me-2"><?= number_format($product['price'], 0, ',', '.') ?>₫</span>
                                                            <span class="text-decoration-line-through text-muted small me-2"><?= number_format($product['original_price'], 0, ',', '.') ?>₫</span>
                                                            <span class="badge bg-danger small">
                                                                -<?= round((1 - $product['price'] / $product['original_price']) * 100) ?>%
                                                            </span>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="h6 text-gold fw-bold"><?= number_format($product['price'], 0, ',', '.') ?>₫</span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <!-- Stock status -->
                                                <div class="mb-3">
                                                    <?php if (!empty($product['stock_quantity']) && $product['stock_quantity'] > 0): ?>
                                                        <span class="text-success small">
                                                            <i class="fas fa-check-circle"></i> Còn hàng
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-danger small">
                                                            <i class="fas fa-times-circle"></i> Hết hàng
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <!-- Actions -->
                                                <div class="mt-auto">
                                                    <div class="d-grid gap-2">
                                                        <a href="<?php echo SITE_URL; ?>/products/<?= $product['product_id'] ?>" 
                                                           class="btn btn-gold">
                                                            <i class="fas fa-eye me-2"></i>Xem chi tiết
                                                        </a>
                                                        <?php if (!empty($product['stock_quantity']) && $product['stock_quantity'] > 0): ?>
                                                            <button type="button" class="btn btn-outline-primary add-to-cart-btn" 
                                                                    data-product-id="<?= $product['product_id'] ?>">
                                                                <i class="fas fa-shopping-cart me-2"></i>Thêm vào giỏ
                                                            </button>
                                                        <?php else: ?>
                                                            <button type="button" class="btn btn-outline-secondary" disabled>
                                                                <i class="fas fa-ban me-2"></i>Hết hàng
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Clear All Modal -->
<div class="modal fade" id="clearAllModal" tabindex="-1" aria-labelledby="clearAllModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="clearAllModalLabel">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Xác nhận xóa tất cả
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có chắc chắn muốn xóa tất cả sản phẩm khỏi danh sách yêu thích?</p>
                <p class="text-muted small mt-2">Hành động này không thể hoàn tác.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline">
                    <input type="hidden" name="action" value="clear_all">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-2"></i>Xóa tất cả
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Remove Product Modal -->
<div class="modal fade" id="removeProductModal" tabindex="-1" aria-labelledby="removeProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="removeProductModalLabel">
                    <i class="fas fa-heart-broken text-danger me-2"></i>
                    Xóa khỏi yêu thích
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có chắc chắn muốn xóa sản phẩm này khỏi danh sách yêu thích?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline" id="removeProductForm">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" id="remove_product_id" value="">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-2"></i>Xóa
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Remove from wishlist button click handler
    document.querySelectorAll('.wishlist-remove-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            document.getElementById('remove_product_id').value = productId;
            
            const modal = new bootstrap.Modal(document.getElementById('removeProductModal'));
            modal.show();
        });
    });
    
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            
            // Show loading state
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang thêm...';
            
            // Simulate API call
            setTimeout(() => {
                // Show success message
                const toast = `
                    <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="fas fa-check-circle me-2"></i> Đã thêm vào giỏ hàng thành công!
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `;
                
                const toastElement = document.createElement('div');
                toastElement.innerHTML = toast;
                document.body.appendChild(toastElement.firstElementChild);
                
                const bsToast = new bootstrap.Toast(toastElement.firstElementChild);
                bsToast.show();
                
                // Remove toast after 3 seconds
                setTimeout(() => {
                    bsToast.dispose();
                    toastElement.remove();
                }, 3000);
                
                // Reset button state
                this.disabled = false;
                this.innerHTML = originalText;
            }, 1000);
        });
    });
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<style>
/* Product Card Styles */
.product-card {
    transition: all 0.3s ease;
    border-radius: 15px;
    overflow: hidden;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.product-card .card-img-top {
    transition: transform 0.3s ease;
}

.product-card:hover .card-img-top {
    transform: scale(1.05);
}

/* Wishlist Remove Button */
.wishlist-remove-btn {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0.8;
    transition: all 0.3s ease;
}

.wishlist-remove-btn:hover {
    opacity: 1;
    transform: scale(1.1);
}

/* Rating Stars */
.rating-stars {
    color: #ffc107;
    font-size: 0.9rem;
}

/* Badge Styles */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

/* Button Styles */
.btn-gold {
    background: linear-gradient(135deg, #F2D98D 0%, #F8E6A0 50%, #E6C068 100%);
    border: none;
    color: #000;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-gold:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
    color: #000;
}

/* Text Gold */
.text-gold {
    color: #d4af37;
}

/* Responsive */
@media (max-width: 768px) {
    .product-card {
        margin-bottom: 1rem;
    }
    
    .wishlist-remove-btn {
        width: 30px;
        height: 30px;
        font-size: 0.8rem;
    }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
