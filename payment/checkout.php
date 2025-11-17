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

// Database connection
$pdo = getConnection();

// Get user's cart items
try {
    $stmt = $pdo->prepare("
        SELECT c.*, p.*, 
               cat.category_name,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        LEFT JOIN categories cat ON p.category_id = cat.category_id
        WHERE c.user_id = ? AND p.is_active = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$user['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cart_items)) {
        header('Location: ../auth/cart.php');
        exit();
    }
    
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
    header('Location: ../auth/cart.php');
    exit();
}

// Initialize coupon variables
$coupon_code = '';
$discount_amount = 0;
$coupon_info = null;
$coupon_error = '';

// Handle coupon validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'validate_coupon') {
    header('Content-Type: application/json');
    $coupon_input = trim($_POST['coupon_code'] ?? '');
    
    if (empty($coupon_input)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã giảm giá']);
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM coupons 
            WHERE coupon_code = ? AND is_active = 1
        ");
        $stmt->execute([$coupon_input]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$coupon) {
            echo json_encode(['success' => false, 'message' => 'Mã giảm giá không tồn tại hoặc đã bị vô hiệu hóa']);
            exit();
        }
        
        // Check validity period
        $now = date('Y-m-d H:i:s');
        if ($coupon['valid_from'] && $now < $coupon['valid_from']) {
            echo json_encode(['success' => false, 'message' => 'Mã giảm giá chưa có hiệu lực']);
            exit();
        }
        if ($coupon['valid_to'] && $now > $coupon['valid_to']) {
            echo json_encode(['success' => false, 'message' => 'Mã giảm giá đã hết hạn']);
            exit();
        }
        
        // Check usage limit
        if ($coupon['usage_limit'] && $coupon['usage_count'] >= $coupon['usage_limit']) {
            echo json_encode(['success' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng']);
            exit();
        }
        
        // Check minimum order amount
        if ($coupon['min_order_amount'] > 0 && $subtotal < $coupon['min_order_amount']) {
            echo json_encode([
                'success' => false, 
                'message' => 'Đơn hàng tối thiểu ' . number_format($coupon['min_order_amount'], 0, ',', '.') . '₫ để sử dụng mã này'
            ]);
            exit();
        }
        
        // Calculate discount
        if ($coupon['discount_type'] === 'percentage') {
            $discount = ($subtotal * $coupon['discount_value']) / 100;
        } else {
            $discount = $coupon['discount_value'];
        }
        
        // Discount cannot exceed subtotal
        if ($discount > $subtotal) {
            $discount = $subtotal;
        }
        
        echo json_encode([
            'success' => true,
            'coupon_code' => $coupon['coupon_code'],
            'coupon_name' => $coupon['coupon_name'],
            'discount_type' => $coupon['discount_type'],
            'discount_value' => $coupon['discount_value'],
            'discount_amount' => $discount,
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping_fee,
            'total_amount' => $subtotal + $shipping_fee - $discount
        ]);
        exit();
        
    } catch (PDOException $e) {
        error_log("Error validating coupon: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi kiểm tra mã giảm giá']);
        exit();
    }
}

// Get user's addresses
try {
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, address_id DESC");
    $stmt->execute([$user['user_id']]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching addresses: " . $e->getMessage());
    $addresses = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'place_order') {
            // Validate required fields
            if (empty($_POST['address_id']) || empty($_POST['payment_method'])) {
                throw new Exception("Vui lòng chọn địa chỉ giao hàng và phương thức thanh toán.");
            }
            
            // Validate address belongs to user
            $stmt = $pdo->prepare("SELECT * FROM addresses WHERE address_id = ? AND user_id = ?");
            $stmt->execute([$_POST['address_id'], $user['user_id']]);
            $selected_address = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$selected_address) {
                throw new Exception("Địa chỉ giao hàng không hợp lệ.");
            }
            
            // Validate and apply coupon if provided
            $coupon_code = trim($_POST['coupon_code'] ?? '');
            $discount_amount = 0;
            
            if (!empty($coupon_code)) {
                $stmt = $pdo->prepare("
                    SELECT * FROM coupons 
                    WHERE coupon_code = ? AND is_active = 1
                ");
                $stmt->execute([$coupon_code]);
                $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($coupon) {
                    // Check validity period
                    $now = date('Y-m-d H:i:s');
                    $is_valid = true;
                    if ($coupon['valid_from'] && $now < $coupon['valid_from']) {
                        $is_valid = false;
                    }
                    if ($coupon['valid_to'] && $now > $coupon['valid_to']) {
                        $is_valid = false;
                    }
                    
                    // Check usage limit
                    if ($coupon['usage_limit'] && $coupon['usage_count'] >= $coupon['usage_limit']) {
                        $is_valid = false;
                    }
                    
                    // Check minimum order amount
                    if ($coupon['min_order_amount'] > 0 && $subtotal < $coupon['min_order_amount']) {
                        $is_valid = false;
                    }
                    
                    if ($is_valid) {
                        // Calculate discount
                        if ($coupon['discount_type'] === 'percentage') {
                            $discount_amount = ($subtotal * $coupon['discount_value']) / 100;
                        } else {
                            $discount_amount = $coupon['discount_value'];
                        }
                        
                        // Discount cannot exceed subtotal
                        if ($discount_amount > $subtotal) {
                            $discount_amount = $subtotal;
                        }
                        
                        // Update coupon usage count
                        $stmt = $pdo->prepare("
                            UPDATE coupons 
                            SET usage_count = usage_count + 1 
                            WHERE coupon_id = ?
                        ");
                        $stmt->execute([$coupon['coupon_id']]);
                    } else {
                        $coupon_code = ''; // Invalid coupon, ignore it
                    }
                } else {
                    $coupon_code = ''; // Coupon not found, ignore it
                }
            }
            
            // Recalculate total with discount
            $final_total = $subtotal + $shipping_fee - $discount_amount;
            
            // Generate order code
            $order_code = 'HBN' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Create order
                $stmt = $pdo->prepare("
                    INSERT INTO orders (order_code, user_id, address_id, payment_method, subtotal, shipping_fee, discount_amount, total_amount, coupon_code, customer_note, order_status, payment_status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid', NOW())
                ");
                $stmt->execute([
                    $order_code,
                    $user['user_id'],
                    $selected_address['address_id'],
                    $_POST['payment_method'],
                    $subtotal,
                    $shipping_fee,
                    $discount_amount,
                    $final_total,
                    $coupon_code ?: null,
                    $_POST['customer_note'] ?? ''
                ]);
                $order_id = $pdo->lastInsertId();
                
                // Create order items
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($cart_items as $item) {
                    $stmt->execute([
                        $order_id,
                        $item['product_id'],
                        $item['product_name'],
                        $item['quantity'],
                        $item['price'],
                        $item['price'] * $item['quantity']
                    ]);
                }
                
                // Clear cart
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user['user_id']]);
                
                $pdo->commit();
                
                // Redirect to order confirmation
                header('Location: payment.php?order_id=' . $order_id);
                exit();
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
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

<!-- Checkout Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <form method="POST" action="" id="checkoutForm">
                    <input type="hidden" name="action" value="place_order">
                    
                    <!-- Shipping Address -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0 py-3">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-map-marker-alt text-gold me-2"></i>
                                Địa chỉ giao hàng
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($addresses)): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Bạn chưa có địa chỉ nào. <a href="../auth/addresses.php" class="alert-link">Thêm địa chỉ mới</a>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($addresses as $address): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card h-100 border-0 shadow-sm address-option">
                                                <div class="card-body p-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="address_id" 
                                                               value="<?= $address['address_id'] ?>" 
                                                               id="address_<?= $address['address_id'] ?>"
                                                               <?= $address['is_default'] ? 'checked' : '' ?>
                                                               required>
                                                        <label class="form-check-label w-100" for="address_<?= $address['address_id'] ?>">
                                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                                <h6 class="mb-0 font-crimson fw-semibold">
                                                                    Địa chỉ giao hàng
                                                                    <?php if ($address['is_default']): ?>
                                                                        <span class="badge bg-gold text-white ms-2">Mặc định</span>
                                                                    <?php endif; ?>
                                                                </h6>
                                                            </div>
                                                            <div class="address-details">
                                                                <p class="mb-1">
                                                                    <strong><?= htmlspecialchars($address['recipient_name']) ?></strong>
                                                                    <?php if (!empty($address['phone'])): ?>
                                                                        <span class="ms-2"><?= htmlspecialchars($address['phone']) ?></span>
                                                                    <?php endif; ?>
                                                                </p>
                                                                <p class="mb-1 small"><?= htmlspecialchars($address['address_line1']) ?></p>
                                                                <?php if (!empty($address['address_line2'])): ?>
                                                                    <p class="mb-1 small"><?= htmlspecialchars($address['address_line2']) ?></p>
                                                                <?php endif; ?>
                                                                <p class="mb-0 small text-muted">
                                                                    <?php 
                                                                    $ward = $address['ward'] ?? '';
                                                                    $district = $address['district'] ?? '';
                                                                    $city = $address['city'] ?? '';
                                                                    
                                                                    $address_parts = array_filter([$ward, $district, $city]);
                                                                    echo htmlspecialchars(implode(', ', $address_parts));
                                                                    ?>
                                                                </p>
                                                            </div>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-3">
                                    <a href="../auth/addresses.php" class="btn btn-outline-gold btn-sm">
                                        <i class="fas fa-plus me-2"></i>Thêm địa chỉ mới
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0 py-3">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-credit-card text-gold me-2"></i>
                                Phương thức thanh toán
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card border-0 shadow-sm payment-option">
                                        <div class="card-body p-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" 
                                                       value="cod" id="payment_cod" required>
                                                <label class="form-check-label w-100" for="payment_cod">
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-money-bill-wave text-success fa-2x me-3"></i>
                                                        <div>
                                                            <h6 class="mb-1 font-crimson fw-semibold">Thanh toán khi nhận hàng</h6>
                                                            <p class="text-muted small mb-0">Thanh toán bằng tiền mặt khi nhận hàng</p>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-0 shadow-sm payment-option">
                                        <div class="card-body p-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="payment_method" 
                                                       value="bank_transfer" id="payment_bank" required>
                                                <label class="form-check-label w-100" for="payment_bank">
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-university text-primary fa-2x me-3"></i>
                                                        <div>
                                                            <h6 class="mb-1 font-crimson fw-semibold">Chuyển khoản ngân hàng</h6>
                                                            <p class="text-muted small mb-0">Thanh toán qua chuyển khoản ngân hàng</p>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Coupon Code -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0 py-3">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-ticket-alt text-gold me-2"></i>
                                Mã giảm giá
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-8">
                                    <input type="text" 
                                           class="form-control" 
                                           id="coupon_code_input" 
                                           name="coupon_code" 
                                           placeholder="Nhập mã giảm giá"
                                           value="">
                                    <div id="coupon_message" class="mt-2 small"></div>
                                </div>
                                <div class="col-md-4">
                                    <button type="button" 
                                            class="btn btn-gold w-100" 
                                            id="apply_coupon_btn">
                                        <i class="fas fa-check me-2"></i>Áp dụng
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" id="applied_coupon_code" name="applied_coupon_code" value="">
                        </div>
                    </div>
                    
                    <!-- Customer Note -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0 py-3">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-sticky-note text-gold me-2"></i>
                                Ghi chú đơn hàng
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <textarea class="form-control" name="customer_note" rows="3" 
                                      placeholder="Ghi chú thêm cho đơn hàng (tùy chọn)"></textarea>
                        </div>
                    </div>
                </form>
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
                        <!-- Order Items -->
                        <div class="mb-4">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                    <img src="<?= htmlspecialchars($item['main_image'] ?? '../assets/images/placeholder.jpg') ?>" 
                                         alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                         class="rounded me-3" 
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 font-crimson fw-semibold small">
                                            <?= htmlspecialchars($item['product_name']) ?>
                                        </h6>
                                        <p class="text-muted small mb-0">
                                            <?= number_format($item['price'], 0, ',', '.') ?>₫ × <?= $item['quantity'] ?>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <span class="fw-semibold">
                                            <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>₫
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Totals -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tạm tính (<?= $total_items ?> sản phẩm):</span>
                            <span class="fw-semibold" id="display_subtotal"><?= number_format($subtotal, 0, ',', '.') ?>₫</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" id="discount_row" style="display: none;">
                            <span>Giảm giá:</span>
                            <span class="fw-semibold text-success" id="display_discount">-0₫</span>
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
                        <div class="d-flex justify-content-between mb-4">
                            <span class="h6 font-crimson">Tổng cộng:</span>
                            <span class="h6 text-gold fw-bold" id="display_total"><?= number_format($total_amount, 0, ',', '.') ?>₫</span>
                        </div>
                        
                        <!-- Place Order Button -->
                        <button type="submit" form="checkoutForm" class="btn btn-gold btn-lg w-100 mb-3">
                            <i class="fas fa-credit-card me-2"></i>Đặt hàng ngay
                        </button>
                        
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
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Store original values
    const originalSubtotal = <?= $subtotal ?>;
    const originalShippingFee = <?= $shipping_fee ?>;
    const originalTotal = <?= $total_amount ?>;
    let appliedCoupon = null;
    
    // Address selection
    document.querySelectorAll('input[name="address_id"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.address-option').forEach(card => {
                card.classList.remove('border-primary');
            });
            if (this.checked) {
                this.closest('.address-option').classList.add('border-primary');
            }
        });
    });
    
    // Payment method selection
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.payment-option').forEach(card => {
                card.classList.remove('border-primary');
            });
            if (this.checked) {
                this.closest('.payment-option').classList.add('border-primary');
            }
        });
    });
    
    // Coupon code validation
    const couponInput = document.getElementById('coupon_code_input');
    const applyCouponBtn = document.getElementById('apply_coupon_btn');
    const couponMessage = document.getElementById('coupon_message');
    const appliedCouponCode = document.getElementById('applied_coupon_code');
    
    function updateTotals(discountAmount = 0) {
        const newTotal = originalSubtotal + originalShippingFee - discountAmount;
        
        // Update discount row
        const discountRow = document.getElementById('discount_row');
        const displayDiscount = document.getElementById('display_discount');
        const displayTotal = document.getElementById('display_total');
        
        if (discountAmount > 0) {
            discountRow.style.display = 'flex';
            displayDiscount.textContent = '-' + formatCurrency(discountAmount);
        } else {
            discountRow.style.display = 'none';
        }
        
        // Update total
        displayTotal.textContent = formatCurrency(newTotal);
    }
    
    function formatCurrency(amount) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + '₫';
    }
    
    applyCouponBtn.addEventListener('click', function() {
        // Handle cancel coupon
        if (appliedCoupon && couponInput.disabled) {
            // Cancel coupon
            appliedCoupon = null;
            appliedCouponCode.value = '';
            couponInput.value = '';
            couponInput.disabled = false;
            couponMessage.innerHTML = '';
            applyCouponBtn.innerHTML = '<i class="fas fa-check me-2"></i>Áp dụng';
            applyCouponBtn.classList.remove('btn-outline-danger');
            applyCouponBtn.classList.add('btn-gold');
            updateTotals(0);
            return;
        }
        
        // Handle apply coupon
        const couponCode = couponInput.value.trim();
        
        if (!couponCode) {
            couponMessage.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>Vui lòng nhập mã giảm giá</span>';
            return;
        }
        
        // Disable button
        applyCouponBtn.disabled = true;
        applyCouponBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang kiểm tra...';
        couponMessage.innerHTML = '';
        
        // Send AJAX request
        const formData = new FormData();
        formData.append('action', 'validate_coupon');
        formData.append('coupon_code', couponCode);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                appliedCoupon = data;
                appliedCouponCode.value = data.coupon_code;
                couponInput.value = data.coupon_code;
                couponInput.disabled = true;
                couponMessage.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>' + data.coupon_name + ' đã được áp dụng!</span>';
                applyCouponBtn.innerHTML = '<i class="fas fa-times me-2"></i>Hủy';
                applyCouponBtn.classList.remove('btn-gold');
                applyCouponBtn.classList.add('btn-outline-danger');
                updateTotals(data.discount_amount);
            } else {
                appliedCoupon = null;
                appliedCouponCode.value = '';
                couponMessage.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>' + data.message + '</span>';
                applyCouponBtn.innerHTML = '<i class="fas fa-check me-2"></i>Áp dụng';
                updateTotals(0);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            couponMessage.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>Có lỗi xảy ra. Vui lòng thử lại.</span>';
            applyCouponBtn.innerHTML = '<i class="fas fa-check me-2"></i>Áp dụng';
        })
        .finally(() => {
            applyCouponBtn.disabled = false;
        });
    });
    
    // Allow Enter key to apply coupon
    couponInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !couponInput.disabled) {
            e.preventDefault();
            applyCouponBtn.click();
        }
    });
    
    // Form validation
    document.getElementById('checkoutForm').addEventListener('submit', function(e) {
        const addressSelected = document.querySelector('input[name="address_id"]:checked');
        const paymentSelected = document.querySelector('input[name="payment_method"]:checked');
        
        if (!addressSelected) {
            e.preventDefault();
            alert('Vui lòng chọn địa chỉ giao hàng');
            return;
        }
        
        if (!paymentSelected) {
            e.preventDefault();
            alert('Vui lòng chọn phương thức thanh toán');
            return;
        }
        
        // Set coupon code from applied coupon
        if (appliedCoupon) {
            document.querySelector('input[name="coupon_code"]').value = appliedCoupon.coupon_code;
        }
        
        // Show loading state
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang xử lý...';
    });
});
</script>

<style>
/* Checkout Section Styles */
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

.address-option, .payment-option {
    transition: all 0.3s ease;
    cursor: pointer;
}

.address-option:hover, .payment-option:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.address-option.border-primary, .payment-option.border-primary {
    border-color: #d4af37 !important;
    box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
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

/* Responsive */
@media (max-width: 768px) {
    .address-option, .payment-option {
        margin-bottom: 1rem;
    }
}
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Checkout page loaded, checking updateCartCount function...');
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
