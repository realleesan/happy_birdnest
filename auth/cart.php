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
                case 'update_quantity':
                    if (empty($_POST['cart_id']) || empty($_POST['quantity'])) {
                        throw new Exception("Thiếu thông tin cần thiết.");
                    }
                    
                    $quantity = (int)$_POST['quantity'];
                    if ($quantity <= 0) {
                        throw new Exception("Số lượng phải lớn hơn 0.");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
                    $stmt->execute([$quantity, $_POST['cart_id'], $user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã cập nhật số lượng sản phẩm!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                    
                case 'remove_item':
                    if (empty($_POST['cart_id'])) {
                        throw new Exception("Thiếu ID sản phẩm cần xóa.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
                    $stmt->execute([$_POST['cart_id'], $user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã xóa sản phẩm khỏi giỏ hàng!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                    
                case 'clear_cart':
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã xóa tất cả sản phẩm khỏi giỏ hàng!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Set page title
$page_title = 'Giỏ Hàng';
$current_page = 'Giỏ Hàng';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Debug session info
error_log("Cart page - Session ID: " . session_id());
error_log("Cart page - User ID: " . ($_SESSION['user_id'] ?? 'Not set'));
error_log("Cart page - User data: " . print_r($user, true));

// Get user's cart items
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("
        SELECT c.*, p.*, 
               cat.category_name,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image,
               (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as average_rating,
               (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as review_count
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        LEFT JOIN categories cat ON p.category_id = cat.category_id
        WHERE c.user_id = ? AND p.is_active = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug cart items
    error_log("Cart items found: " . count($cart_items));
    error_log("Cart items data: " . print_r($cart_items, true));
    
    // Calculate totals
    $subtotal = 0;
    $total_items = 0;
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
        $total_items += $item['quantity'];
    }
    
    $shipping_fee = $subtotal >= 500000 ? 0 : 30000; // Free shipping for orders over 500k
    $total_amount = $subtotal + $shipping_fee;
    
} catch (PDOException $e) {
    error_log("Error fetching cart items: " . $e->getMessage());
    $cart_items = [];
    $subtotal = 0;
    $total_items = 0;
    $shipping_fee = 0;
    $total_amount = 0;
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

<!-- Cart Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $active_page = 'cart';
            include __DIR__ . '/../includes/components/sidebar-account.php'; 
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-shopping-cart text-gold me-2"></i>
                            Giỏ hàng của tôi
                            <span class="badge bg-gold text-white ms-2"><?= $total_items ?> sản phẩm</span>
                        </h5>
                        <?php if (!empty($cart_items)): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#clearCartModal">
                                    <i class="fas fa-trash-alt me-1"></i>Xóa tất cả
                                </button>
                                <?php require_once __DIR__ . '/../includes/config.php'; ?>
                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-outline-gold btn-sm">
                                    <i class="fas fa-plus me-1"></i>Tiếp tục mua sắm
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($cart_items)): ?>
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                                </div>
                                <h5 class="font-crimson mb-3">Giỏ hàng trống</h5>
                                <p class="text-muted mb-4">Bạn chưa có sản phẩm nào trong giỏ hàng</p>
                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-gold">
                                    <i class="fas fa-shopping-bag me-2"></i>Khám phá sản phẩm
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <!-- Cart Items -->
                                <div class="col-lg-8">
                                    <?php foreach ($cart_items as $item): ?>
                                        <div class="card border-0 shadow-sm mb-3 cart-item">
                                            <div class="card-body p-4">
                                                <div class="row align-items-center">
                                                    <div class="col-md-2">
                                                        <img src="<?= htmlspecialchars($item['main_image'] ?? '../assets/images/placeholder.jpg') ?>" 
                                                             alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                             class="img-fluid rounded" 
                                                             style="height: 80px; object-fit: cover;">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <h6 class="font-crimson fw-semibold mb-1">
                                                            <a href="<?php echo SITE_URL; ?>/products/<?= $item['product_id'] ?>" 
                                                               class="text-decoration-none text-dark">
                                                                <?= htmlspecialchars($item['product_name']) ?>
                                                            </a>
                                                        </h6>
                                                        <p class="text-muted small mb-1"><?= htmlspecialchars($item['category_name'] ?? '') ?></p>
                                                        
                                                        <!-- Stock status -->
                                                        <?php if (!empty($item['stock_quantity']) && $item['stock_quantity'] > 0): ?>
                                                            <span class="text-success small">
                                                                <i class="fas fa-check-circle"></i> Còn hàng
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-danger small">
                                                                <i class="fas fa-times-circle"></i> Hết hàng
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="quantity-controls">
                                                            <label class="form-label small text-muted mb-2 d-block">Số lượng:</label>
                                                            <div class="d-flex align-items-center justify-content-center">
                                                                <button class="btn btn-outline-secondary btn-sm quantity-btn" 
                                                                        data-cart-id="<?= $item['cart_id'] ?>" 
                                                                        data-action="decrease">
                                                                    <i class="fas fa-minus"></i>
                                                                </button>
                                                                <input type="number" 
                                                                       class="form-control text-center mx-2 quantity-input" 
                                                                       value="<?= $item['quantity'] ?>" 
                                                                       min="1" 
                                                                       max="<?= $item['stock_quantity'] ?>" 
                                                                       data-cart-id="<?= $item['cart_id'] ?>"
                                                                       style="width: 70px;">
                                                                <button class="btn btn-outline-secondary btn-sm quantity-btn" 
                                                                        data-cart-id="<?= $item['cart_id'] ?>" 
                                                                        data-action="increase">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="price-section">
                                                            <label class="form-label small text-muted mb-2 d-block">Thành tiền:</label>
                                                            <div class="text-center">
                                                                <div class="h6 text-gold fw-bold mb-1">
                                                                    <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>₫
                                                                </div>
                                                                <?php if ($item['quantity'] > 1): ?>
                                                                    <small class="text-muted">
                                                                        <?= number_format($item['price'], 0, ',', '.') ?>₫ × <?= $item['quantity'] ?>
                                                                    </small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="action-buttons">
                                                            <label class="form-label small text-muted mb-2 d-block">Thao tác:</label>
                                                            <div class="d-flex justify-content-center gap-2">
                                                                <button class="btn btn-outline-primary btn-sm action-btn" 
                                                                        onclick="window.location.href='<?php echo SITE_URL; ?>/products/<?= $item['product_id'] ?>'"
                                                                        title="Xem chi tiết">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                                <button class="btn btn-outline-danger btn-sm action-btn remove-item-btn" 
                                                                        data-cart-id="<?= $item['cart_id'] ?>"
                                                                        title="Xóa khỏi giỏ hàng">
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Order Summary -->
                                <div class="col-lg-4">
                                    <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0 font-crimson fw-semibold">
                                                <i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng
                                            </h6>
                                        </div>
                                        <div class="card-body p-4">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Tạm tính (<?= $total_items ?> sản phẩm):</span>
                                                <span class="fw-semibold"><?= number_format($subtotal, 0, ',', '.') ?>₫</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Phí vận chuyển:</span>
                                                <span class="fw-semibold">
                                                    <?php if ($shipping_fee == 0): ?>
                                                        <span class="text-success">Miễn phí</span>
                                                    <?php else: ?>
                                                        <?= number_format($shipping_fee, 0, ',', '.') ?>₫
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                            <?php if ($shipping_fee > 0): ?>
                                                <div class="alert alert-info py-2 mb-3">
                                                    <small>
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        Mua thêm <?= number_format(500000 - $subtotal, 0, ',', '.') ?>₫ để được miễn phí vận chuyển
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                            <hr>
                                            <div class="d-flex justify-content-between mb-3">
                                                <span class="h6 font-crimson">Tổng cộng:</span>
                                                <span class="h6 text-gold fw-bold"><?= number_format($total_amount, 0, ',', '.') ?>₫</span>
                                            </div>
                                            
                                            <div class="d-grid gap-2">
                                                <a href="<?php echo SITE_URL; ?>/payment/checkout" class="btn btn-gold btn-lg">
                                                    <i class="fas fa-credit-card me-2"></i>Thanh toán ngay
                                                </a>
                                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-outline-gold">
                                                    <i class="fas fa-shopping-bag me-2"></i>Tiếp tục mua sắm
                                                </a>
                                            </div>
                                            
                                            <!-- Security badges -->
                                            <div class="mt-4 pt-3 border-top">
                                                <div class="row text-center">
                                                    <div class="col-4">
                                                        <i class="fas fa-shield-alt text-success mb-1"></i>
                                                        <small class="d-block text-muted">Bảo mật</small>
                                                    </div>
                                                    <div class="col-4">
                                                        <i class="fas fa-truck text-primary mb-1"></i>
                                                        <small class="d-block text-muted">Giao hàng</small>
                                                    </div>
                                                    <div class="col-4">
                                                        <i class="fas fa-undo text-warning mb-1"></i>
                                                        <small class="d-block text-muted">Đổi trả</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Clear Cart Modal -->
<div class="modal fade" id="clearCartModal" tabindex="-1" aria-labelledby="clearCartModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="clearCartModalLabel">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Xác nhận xóa tất cả
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có chắc chắn muốn xóa tất cả sản phẩm khỏi giỏ hàng?</p>
                <p class="text-muted small mt-2">Hành động này không thể hoàn tác.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline">
                    <input type="hidden" name="action" value="clear_cart">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-2"></i>Xóa tất cả
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Remove Item Modal -->
<div class="modal fade" id="removeItemModal" tabindex="-1" aria-labelledby="removeItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="removeItemModalLabel">
                    <i class="fas fa-trash-alt text-danger me-2"></i>
                    Xóa sản phẩm
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có chắc chắn muốn xóa sản phẩm này khỏi giỏ hàng?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline" id="removeItemForm">
                    <input type="hidden" name="action" value="remove_item">
                    <input type="hidden" name="cart_id" id="remove_cart_id" value="">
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
    // Quantity update functionality
    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            const action = this.dataset.action;
            const input = document.querySelector(`input[data-cart-id="${cartId}"]`);
            let newQuantity = parseInt(input.value);
            
            if (action === 'increase') {
                newQuantity++;
            } else if (action === 'decrease' && newQuantity > 1) {
                newQuantity--;
            }
            
            if (newQuantity !== parseInt(input.value)) {
                updateQuantity(cartId, newQuantity);
            }
        });
    });
    
    // Quantity input change
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const cartId = this.dataset.cartId;
            const quantity = parseInt(this.value);
            
            if (quantity > 0) {
                updateQuantity(cartId, quantity);
            }
        });
    });
    
    // Remove item button
    document.querySelectorAll('.remove-item-btn').forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            document.getElementById('remove_cart_id').value = cartId;
            
            const modal = new bootstrap.Modal(document.getElementById('removeItemModal'));
            modal.show();
        });
    });
    
    function updateQuantity(cartId, quantity) {
        const formData = new FormData();
        formData.append('action', 'update_quantity');
        formData.append('cart_id', cartId);
        formData.append('quantity', quantity);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(() => {
            // Update cart count in header before reload
            if (typeof updateCartCount === 'function') {
                updateCartCount();
            }
            location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Có lỗi xảy ra khi cập nhật số lượng');
        });
    }
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<style>
/* Cart Section Styles */
.account-section {
    padding: 60px 0;
}

.account-section .card {
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.account-section .card:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.cart-item {
    transition: all 0.3s ease;
    border-radius: 10px;
    margin-bottom: 1.5rem;
}

.cart-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

/* Quantity Controls */
.quantity-controls {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 10px;
    border: 1px solid #e9ecef;
}

.quantity-btn {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    background: white;
    transition: all 0.3s ease;
}

.quantity-btn:hover {
    background: #f8f9fa;
    border-color: #d4af37;
    transform: scale(1.05);
}

.quantity-input {
    border-radius: 8px;
    border: 1px solid #dee2e6;
    font-weight: 600;
    text-align: center;
}

.quantity-input:focus {
    border-color: #d4af37;
    box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
}

/* Price Section */
.price-section {
    padding: 1rem;
    background: linear-gradient(135deg, #fff9e6 0%, #f8f9fa 100%);
    border-radius: 10px;
    border: 1px solid #e9ecef;
}

/* Action Buttons */
.action-buttons {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 10px;
    border: 1px solid #e9ecef;
}

.action-btn {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: all 0.3s ease;
    border: 1px solid #dee2e6;
}

.action-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.remove-item-btn:hover {
    background-color: #dc3545;
    border-color: #dc3545;
    color: white;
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

.btn-outline-gold {
    border: 2px solid #d4af37;
    color: #d4af37;
    background: transparent;
    transition: all 0.3s ease;
}

.btn-outline-gold:hover {
    background: #d4af37;
    color: #000;
    transform: translateY(-2px);
}

/* Text Gold */
.text-gold {
    color: #d4af37;
}

/* Badge Styles */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

/* Sticky positioning */
.sticky-top {
    position: sticky;
    top: 20px;
}

/* Responsive Design */
@media (max-width: 992px) {
    .cart-item .row > div {
        margin-bottom: 1rem;
    }
    
    .quantity-controls,
    .price-section,
    .action-buttons {
        margin-bottom: 1rem;
    }
}

@media (max-width: 768px) {
    .cart-item {
        margin-bottom: 1rem;
    }
    
    .cart-item .card-body {
        padding: 1rem;
    }
    
    .quantity-controls,
    .price-section,
    .action-buttons {
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }
    
    .quantity-btn, .action-btn {
        width: 35px;
        height: 35px;
        font-size: 0.8rem;
    }
    
    .quantity-input {
        width: 60px;
        font-size: 0.9rem;
    }
    
    .form-label {
        font-size: 0.8rem;
    }
    
    .h6 {
        font-size: 1rem;
    }
}

@media (max-width: 576px) {
    .cart-item .row {
        flex-direction: column;
    }
    
    .cart-item .col-md-2,
    .cart-item .col-md-3 {
        width: 100%;
        margin-bottom: 1rem;
    }
    
    .quantity-controls,
    .price-section,
    .action-buttons {
        text-align: center;
    }
    
    .d-flex.justify-content-center {
        justify-content: center !important;
    }
    
    .text-end {
        text-align: center !important;
    }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
