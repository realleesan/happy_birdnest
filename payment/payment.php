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
               o.created_at as order_created_at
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
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.*,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error fetching order details: " . $e->getMessage());
    header('Location: ../auth/cart.php');
    exit();
}

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'process_payment') {
            // Update order status based on payment method
            $payment_status = 'paid';
            $order_status = 'confirmed';
            
            if ($order['payment_method'] === 'cod') {
                $payment_status = 'unpaid';
                $order_status = 'pending';
            }
            
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET payment_status = ?, order_status = ?, updated_at = NOW() 
                WHERE order_id = ?
            ");
            $stmt->execute([$payment_status, $order_status, $order_id]);
            
            // Redirect to success page
            header('Location: payment-success.php?order_id=' . $order_id);
            exit();
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Set page title
$page_title = 'Thanh Toán';
$current_page = 'Thanh Toán';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';
?>

<?php if (isset($error_message)): ?>
    <div class="container mt-4">
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    </div>
<?php endif; ?>

<!-- Payment Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Order Confirmation -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-check-circle me-2"></i>
                            Đơn hàng đã được tạo thành công
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Mã đơn hàng:</strong> <span class="text-gold"><?= htmlspecialchars($order['order_code']) ?></span></p>
                                <p class="mb-2"><strong>Ngày đặt:</strong> 
                                    <?php 
                                    $order_date = $order['order_created_at'] ?? $order['created_at'] ?? null;
                                    if (!empty($order_date)) {
                                        echo date('d/m/Y H:i', strtotime($order_date));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </p>
                                <p class="mb-0"><strong>Trạng thái:</strong> 
                                    <span class="badge bg-warning"><?= ucfirst($order['order_status']) ?></span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Phương thức thanh toán:</strong> 
                                    <?php
                                    $payment_methods = [
                                        'cod' => 'Thanh toán khi nhận hàng',
                                        'bank_transfer' => 'Chuyển khoản ngân hàng',
                                        'momo' => 'Ví MoMo',
                                        'vnpay' => 'VNPay'
                                    ];
                                    echo $payment_methods[$order['payment_method']] ?? $order['payment_method'];
                                    ?>
                                </p>
                                <p class="mb-0"><strong>Tổng tiền:</strong> 
                                    <span class="h6 text-gold fw-bold"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Order Items -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-shopping-bag text-gold me-2"></i>
                            Sản phẩm đã đặt
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($order_items as $item): ?>
                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                <img src="<?= htmlspecialchars($item['main_image'] ?? '../assets/images/placeholder.jpg') ?>" 
                                     alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                     class="rounded me-3" 
                                     style="width: 80px; height: 80px; object-fit: cover;">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 font-crimson fw-semibold">
                                        <?= htmlspecialchars($item['product_name']) ?>
                                    </h6>
                                    <p class="text-muted small mb-1">
                                        <?= number_format($item['unit_price'], 0, ',', '.') ?>₫ × <?= $item['quantity'] ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="h6 text-gold fw-bold">
                                        <?= number_format($item['total_price'], 0, ',', '.') ?>₫
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Shipping Address -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-map-marker-alt text-gold me-2"></i>
                            Địa chỉ giao hàng
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="address-details">
                            <p class="mb-1">
                                <strong><?= htmlspecialchars($order['recipient_name'] ?? '') ?></strong>
                                <?php if (!empty($order['phone'])): ?>
                                    <span class="ms-2"><?= htmlspecialchars($order['phone']) ?></span>
                                <?php endif; ?>
                            </p>
                            <p class="mb-1"><?= htmlspecialchars($order['address_line1'] ?? '') ?></p>
                            <?php if (!empty($order['address_line2'])): ?>
                                <p class="mb-1"><?= htmlspecialchars($order['address_line2']) ?></p>
                            <?php endif; ?>
                            <p class="mb-0 text-muted">
                                <?php 
                                $ward = $order['ward'] ?? '';
                                $district = $order['district'] ?? '';
                                $city = $order['city'] ?? '';
                                
                                $address_parts = array_filter([$ward, $district, $city]);
                                echo htmlspecialchars(implode(', ', $address_parts));
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Processing -->
                <?php if ($order['payment_method'] === 'cod'): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                Thanh toán khi nhận hàng
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Bạn sẽ thanh toán bằng tiền mặt khi nhận hàng. Vui lòng chuẩn bị số tiền: 
                                <strong><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</strong>
                            </div>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="process_payment">
                                <button type="submit" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-check me-2"></i>Xác nhận đơn hàng
                                </button>
                            </form>
                        </div>
                    </div>
                <?php elseif ($order['payment_method'] === 'bank_transfer'): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-university me-2"></i>
                                Chuyển khoản ngân hàng
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="font-crimson fw-semibold mb-3">Thông tin chuyển khoản</h6>
                                    <div class="bank-info">
                                        <p class="mb-2"><strong>Ngân hàng:</strong> Vietcombank</p>
                                        <p class="mb-2"><strong>Số tài khoản:</strong> 1234567890</p>
                                        <p class="mb-2"><strong>Chủ tài khoản:</strong> Công ty TNHH Happy Bird's Nest</p>
                                        <p class="mb-0"><strong>Số tiền:</strong> 
                                            <span class="h6 text-gold fw-bold"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="font-crimson fw-semibold mb-3">Nội dung chuyển khoản</h6>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" 
                                               value="<?= htmlspecialchars($order['order_code']) ?>" 
                                               id="transfer_content" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="copyTransferContent()">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <p class="text-muted small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Vui lòng ghi đúng nội dung chuyển khoản để chúng tôi có thể xác nhận đơn hàng của bạn.
                                    </p>
                                </div>
                            </div>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="process_payment">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-check me-2"></i>Đã chuyển khoản
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Order Summary -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h6 class="mb-0 font-crimson fw-semibold">
                            <i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tạm tính:</span>
                            <span class="fw-semibold"><?= number_format($order['subtotal'], 0, ',', '.') ?>₫</span>
                        </div>
                        <?php if (!empty($order['discount_amount']) && $order['discount_amount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Giảm giá<?php if (!empty($order['coupon_code'])): ?> (<?= htmlspecialchars($order['coupon_code']) ?>)<?php endif; ?>:</span>
                                <span class="fw-semibold text-success">-<?= number_format($order['discount_amount'], 0, ',', '.') ?>₫</span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Phí vận chuyển:</span>
                            <span class="fw-semibold">
                                <?php if ($order['shipping_fee'] == 0): ?>
                                    <span class="text-success">Miễn phí</span>
                                <?php else: ?>
                                    <?= number_format($order['shipping_fee'], 0, ',', '.') ?>₫
                                <?php endif; ?>
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="h6 font-crimson">Tổng cộng:</span>
                            <span class="h6 text-gold fw-bold"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</span>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="../auth/orders.php" class="btn btn-outline-gold">
                                <i class="fas fa-list me-2"></i>Xem đơn hàng của tôi
                            </a>
                            <a href="../products.php" class="btn btn-gold">
                                <i class="fas fa-shopping-bag me-2"></i>Tiếp tục mua sắm
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function copyTransferContent() {
    const input = document.getElementById('transfer_content');
    input.select();
    input.setSelectionRange(0, 99999); // For mobile devices
    document.execCommand('copy');
    
    // Show success message
    const toast = `
        <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-check-circle me-2"></i> Đã sao chép nội dung chuyển khoản!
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
}
</script>

<style>
/* Payment Section Styles */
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

/* Badge Styles */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

/* Bank Info */
.bank-info {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #d4af37;
}

/* Responsive */
@media (max-width: 768px) {
    .bank-info {
        margin-bottom: 1rem;
    }
}
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Payment page loaded, checking updateCartCount function...');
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
