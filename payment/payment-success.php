<?php
// Include authentication functions
require_once __DIR__ . '/../auth/auth.php';

// Require login
requireLogin();

// Get current user data
$user = getCurrentUser();
if (!$user) {
    header('Location: ../auth/login.php');
    exit();
}

// Get order ID from URL
$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    header('Location: ../auth/cart.php');
    exit();
}

// Database connection
$pdo = getConnection();

// Get order details
try {
    $stmt = $pdo->prepare("
        SELECT o.*, a.*, 
               a.recipient_name,
               o.created_at as order_created_at,
               o.updated_at as order_updated_at
        FROM orders o
        LEFT JOIN addresses a ON o.address_id = a.address_id
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $user['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        header('Location: ../auth/cart.php');
        exit();
    }
    
} catch (PDOException $e) {
    error_log("Error fetching order details: " . $e->getMessage());
    header('Location: ../auth/cart.php');
    exit();
}

// Set page title
$page_title = 'Thanh Toán Thành Công';
$current_page = 'Thanh Toán Thành Công';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';
?>

<!-- Success Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Success Message -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body text-center p-5">
                        <div class="mb-4">
                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                        </div>
                        <h2 class="font-crimson fw-bold text-success mb-3">Thanh toán thành công!</h2>
                        <p class="text-muted mb-4">Cảm ơn bạn đã đặt hàng. Chúng tôi sẽ xử lý đơn hàng của bạn trong thời gian sớm nhất.</p>
                        
                        <div class="row text-center">
                            <div class="col-md-4 mb-3">
                                <div class="p-3">
                                    <i class="fas fa-receipt text-primary fa-2x mb-2"></i>
                                    <h6 class="font-crimson fw-semibold">Mã đơn hàng</h6>
                                    <p class="text-muted small"><?= htmlspecialchars($order['order_code']) ?></p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="p-3">
                                    <i class="fas fa-money-bill-wave text-success fa-2x mb-2"></i>
                                    <h6 class="font-crimson fw-semibold">Tổng tiền</h6>
                                    <p class="text-muted small"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="p-3">
                                    <i class="fas fa-clock text-warning fa-2x mb-2"></i>
                                    <h6 class="font-crimson fw-semibold">Thời gian</h6>
                                    <p class="text-muted small">
                                        <?php 
                                        $order_time = $order['order_updated_at'] ?? $order['order_created_at'] ?? $order['updated_at'] ?? $order['created_at'] ?? null;
                                        if (!empty($order_time)) {
                                            echo date('d/m/Y H:i', strtotime($order_time));
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Next Steps -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-list-check text-gold me-2"></i>
                            Các bước tiếp theo
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px;">
                                            <span class="fw-bold">1</span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="font-crimson fw-semibold mb-1">Xác nhận đơn hàng</h6>
                                        <p class="text-muted small mb-0">Chúng tôi sẽ gửi email xác nhận đến địa chỉ email của bạn.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px;">
                                            <span class="fw-bold">2</span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="font-crimson fw-semibold mb-1">Chuẩn bị hàng</h6>
                                        <p class="text-muted small mb-0">Đơn hàng sẽ được chuẩn bị và đóng gói cẩn thận.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px;">
                                            <span class="fw-bold">3</span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="font-crimson fw-semibold mb-1">Giao hàng</h6>
                                        <p class="text-muted small mb-0">Đơn hàng sẽ được giao đến địa chỉ bạn đã cung cấp.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px;">
                                            <span class="fw-bold">4</span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="font-crimson fw-semibold mb-1">Hoàn thành</h6>
                                        <p class="text-muted small mb-0">Bạn sẽ nhận được thông báo khi đơn hàng được giao thành công.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Information -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-headset text-gold me-2"></i>
                            Hỗ trợ khách hàng
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-phone text-primary me-3"></i>
                                    <div>
                                        <h6 class="font-crimson fw-semibold mb-1">Hotline</h6>
                                        <p class="text-muted small mb-0">0909 123 456</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-envelope text-primary me-3"></i>
                                    <div>
                                        <h6 class="font-crimson fw-semibold mb-1">Email</h6>
                                        <p class="text-muted small mb-0">support@happybirdnest.com</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-clock text-primary me-3"></i>
                                    <div>
                                        <h6 class="font-crimson fw-semibold mb-1">Giờ làm việc</h6>
                                        <p class="text-muted small mb-0">8:00 - 17:00 (T2-T6)</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-comments text-primary me-3"></i>
                                    <div>
                                        <h6 class="font-crimson fw-semibold mb-1">Chat trực tuyến</h6>
                                        <p class="text-muted small mb-0">Có sẵn 24/7</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                            <a href="../auth/orders.php" class="btn btn-gold btn-lg me-md-2">
                                <i class="fas fa-list me-2"></i>Xem đơn hàng của tôi
                            </a>
                            <a href="../products.php" class="btn btn-outline-gold btn-lg">
                                <i class="fas fa-shopping-bag me-2"></i>Tiếp tục mua sắm
                            </a>
                        </div>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted small mb-0">
                                <i class="fas fa-info-circle me-1"></i>
                                Bạn có thể theo dõi trạng thái đơn hàng trong mục "Đơn hàng" của tài khoản.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Success Section Styles */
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

/* Step indicators */
.bg-primary, .bg-warning, .bg-info, .bg-success {
    transition: all 0.3s ease;
}

/* Responsive */
@media (max-width: 768px) {
    .d-md-flex {
        flex-direction: column;
    }
    
    .me-md-2 {
        margin-right: 0 !important;
        margin-bottom: 1rem;
    }
}
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Payment success page loaded, checking updateCartCount function...');
    console.log('updateCartCount function exists:', typeof updateCartCount === 'function');
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    } else {
        console.log('updateCartCount function not found, trying direct load...');
        // Fallback: try to load cart count directly
        if (typeof loadCartCount === 'function') {
            loadCartCount();
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
