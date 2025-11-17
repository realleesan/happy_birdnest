<?php
/**
 * View Order Details
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Chi Tiết Đơn Hàng';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Đơn Hàng'],
    ['url' => 'view.php', 'label' => 'Chi Tiết']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get order ID
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get order details
try {
    $stmt = $db->prepare("
        SELECT o.*, 
               u.user_id, u.first_name, u.last_name, u.email, u.phone as user_phone,
               a.recipient_name, a.phone, a.address_line1, a.address_line2, 
               a.ward, a.district, a.city
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        LEFT JOIN addresses a ON o.address_id = a.address_id
        WHERE o.order_id = :order_id
    ");
    $stmt->execute(['order_id' => $order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
    // Get order items
    $items_stmt = $db->prepare("
        SELECT oi.*, 
               p.product_id, p.product_slug,
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as product_image
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = :order_id
        ORDER BY oi.order_item_id
    ");
    $items_stmt->execute(['order_id' => $order_id]);
    $order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("View Order Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['order_status'] ?? '';
        $new_payment_status = $_POST['payment_status'] ?? '';
        
        try {
            $update_stmt = $db->prepare("
                UPDATE orders 
                SET order_status = :order_status,
                    payment_status = :payment_status,
                    updated_at = NOW()
                WHERE order_id = :order_id
            ");
            $update_stmt->execute([
                ':order_status' => $new_status,
                ':payment_status' => $new_payment_status,
                ':order_id' => $order_id
            ]);
            
            $order['order_status'] = $new_status;
            $order['payment_status'] = $new_payment_status;
            $success_message = 'Đã cập nhật trạng thái đơn hàng thành công!';
            
        } catch (PDOException $e) {
            error_log("Update Order Status Error: " . $e->getMessage());
            $error_message = 'Không thể cập nhật trạng thái. Vui lòng thử lại.';
        }
    }
}

function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function getOrderStatusBadge($status) {
    $badges = [
        'pending' => ['label' => 'Chờ xử lý', 'class' => 'warning'],
        'confirmed' => ['label' => 'Đã xác nhận', 'class' => 'info'],
        'processing' => ['label' => 'Đang xử lý', 'class' => 'primary'],
        'shipping' => ['label' => 'Đang giao', 'class' => 'info'],
        'delivered' => ['label' => 'Đã giao', 'class' => 'success'],
        'cancelled' => ['label' => 'Đã hủy', 'class' => 'danger']
    ];
    $badge = $badges[$status] ?? ['label' => $status, 'class' => 'secondary'];
    return "<span class='badge bg-{$badge['class']}'>{$badge['label']}</span>";
}

function getPaymentStatusBadge($status) {
    $badges = [
        'unpaid' => ['label' => 'Chưa thanh toán', 'class' => 'warning'],
        'paid' => ['label' => 'Đã thanh toán', 'class' => 'success'],
        'refunded' => ['label' => 'Đã hoàn tiền', 'class' => 'danger']
    ];
    $badge = $badges[$status] ?? ['label' => $status, 'class' => 'secondary'];
    return "<span class='badge bg-{$badge['class']}'>{$badge['label']}</span>";
}

function getPaymentMethodLabel($method) {
    $methods = [
        'cod' => 'Thanh toán khi nhận hàng',
        'bank_transfer' => 'Chuyển khoản ngân hàng',
        'momo' => 'MoMo',
        'vnpay' => 'VNPay'
    ];
    return $methods[$method] ?? $method;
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

<!-- Order Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Đơn Hàng #<?php echo htmlspecialchars($order['order_code']); ?></h2>
        <p class="text-muted mb-0">Ngày đặt: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Quay Lại
    </a>
</div>

<div class="row g-4">
    <!-- Left Column -->
    <div class="col-lg-8">
        <!-- Order Items -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">Sản Phẩm Trong Đơn</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 80px;">Ảnh</th>
                                <th>Sản Phẩm</th>
                                <th style="width: 100px;" class="text-center">Số Lượng</th>
                                <th style="width: 150px;" class="text-end">Đơn Giá</th>
                                <th style="width: 150px;" class="text-end">Thành Tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['product_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['product_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px; border-radius: 4px;">
                                                <i class="fas fa-box text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                        <?php if ($item['product_id']): ?>
                                            <a href="<?php echo SITE_URL; ?>/admin/products/edit.php?id=<?php echo $item['product_id']; ?>" 
                                               target="_blank" 
                                               class="small text-muted">
                                                Xem sản phẩm <i class="fas fa-external-link-alt ms-1"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo number_format($item['quantity']); ?></td>
                                    <td class="text-end"><?php echo formatCurrency($item['unit_price']); ?></td>
                                    <td class="text-end fw-bold text-gold"><?php echo formatCurrency($item['total_price']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">Tạm tính:</td>
                                <td class="text-end"><?php echo formatCurrency($order['subtotal']); ?></td>
                            </tr>
                            <?php if ($order['shipping_fee'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-end fw-semibold">Phí vận chuyển:</td>
                                <td class="text-end"><?php echo formatCurrency($order['shipping_fee']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($order['discount_amount'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-end fw-semibold text-success">Giảm giá:</td>
                                <td class="text-end text-success">-<?php echo formatCurrency($order['discount_amount']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($order['coupon_code'])): ?>
                            <tr>
                                <td colspan="4" class="text-end small text-muted">Mã giảm giá: <code><?php echo htmlspecialchars($order['coupon_code']); ?></code></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="border-top">
                                <td colspan="4" class="text-end fw-bold fs-5">Tổng cộng:</td>
                                <td class="text-end fw-bold fs-5 text-gold"><?php echo formatCurrency($order['total_amount']); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Customer Note -->
        <?php if (!empty($order['customer_note'])): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Ghi Chú Của Khách Hàng</h5>
                </div>
                <div class="card-body">
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($order['customer_note'])); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Right Column -->
    <div class="col-lg-4">
        <!-- Update Status -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">Cập Nhật Trạng Thái</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Trạng Thái Đơn Hàng</label>
                        <select name="order_status" class="form-select" required>
                            <option value="pending" <?php echo $order['order_status'] === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                            <option value="confirmed" <?php echo $order['order_status'] === 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                            <option value="processing" <?php echo $order['order_status'] === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                            <option value="shipping" <?php echo $order['order_status'] === 'shipping' ? 'selected' : ''; ?>>Đang giao</option>
                            <option value="delivered" <?php echo $order['order_status'] === 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                            <option value="cancelled" <?php echo $order['order_status'] === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Trạng Thái Thanh Toán</label>
                        <select name="payment_status" class="form-select" required>
                            <option value="unpaid" <?php echo $order['payment_status'] === 'unpaid' ? 'selected' : ''; ?>>Chưa thanh toán</option>
                            <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>Đã thanh toán</option>
                            <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Đã hoàn tiền</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="update_status" class="btn btn-gold w-100">
                        <i class="fas fa-save me-2"></i>Cập Nhật
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Order Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Đơn Hàng</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Mã đơn hàng:</small>
                    <strong><?php echo htmlspecialchars($order['order_code']); ?></strong>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Trạng thái:</small>
                    <?php echo getOrderStatusBadge($order['order_status']); ?>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Thanh toán:</small>
                    <?php echo getPaymentStatusBadge($order['payment_status']); ?>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Phương thức:</small>
                    <div><?php echo getPaymentMethodLabel($order['payment_method']); ?></div>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Ngày đặt:</small>
                    <div><?php echo date('d/m/Y H:i:s', strtotime($order['created_at'])); ?></div>
                </div>
                <?php if ($order['updated_at'] !== $order['created_at']): ?>
                <div>
                    <small class="text-muted d-block mb-1">Cập nhật lần cuối:</small>
                    <div><?php echo date('d/m/Y H:i:s', strtotime($order['updated_at'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Customer Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Khách Hàng</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <small class="text-muted d-block mb-1">Tên:</small>
                    <div class="fw-semibold"><?php echo htmlspecialchars(trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? ''))); ?></div>
                </div>
                <div class="mb-2">
                    <small class="text-muted d-block mb-1">Email:</small>
                    <div><?php echo htmlspecialchars($order['email'] ?? ''); ?></div>
                </div>
                <?php if (!empty($order['user_phone'])): ?>
                <div class="mb-2">
                    <small class="text-muted d-block mb-1">Điện thoại:</small>
                    <div><?php echo htmlspecialchars($order['user_phone']); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Shipping Address -->
        <?php if ($order['address_id']): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Địa Chỉ Giao Hàng</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Người nhận:</small>
                        <div class="fw-semibold"><?php echo htmlspecialchars($order['recipient_name'] ?? ''); ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block mb-1">Điện thoại:</small>
                        <div><?php echo htmlspecialchars($order['phone'] ?? ''); ?></div>
                    </div>
                    <div>
                        <small class="text-muted d-block mb-1">Địa chỉ:</small>
                        <div>
                            <?php echo htmlspecialchars($order['address_line1'] ?? ''); ?><br>
                            <?php if (!empty($order['address_line2'])): ?>
                                <?php echo htmlspecialchars($order['address_line2']); ?><br>
                            <?php endif; ?>
                            <?php if (!empty($order['ward'])): ?>
                                <?php echo htmlspecialchars($order['ward']); ?>, 
                            <?php endif; ?>
                            <?php echo htmlspecialchars($order['district'] ?? ''); ?>, 
                            <?php echo htmlspecialchars($order['city'] ?? ''); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

