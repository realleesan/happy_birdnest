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
                case 'cancel_order':
                    if (empty($_POST['order_id'])) {
                        throw new Exception("Thiếu ID đơn hàng cần hủy.");
                    }
                    
                    // Check if order can be cancelled (only pending orders)
                    $stmt = $pdo->prepare("SELECT order_status FROM orders WHERE order_id = ? AND user_id = ?");
                    $stmt->execute([$_POST['order_id'], $user['user_id']]);
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$order) {
                        throw new Exception("Không tìm thấy đơn hàng.");
                    }
                    
                    if ($order['order_status'] !== 'pending') {
                        throw new Exception("Chỉ có thể hủy đơn hàng đang chờ xử lý.");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE order_id = ? AND user_id = ?");
                    $stmt->execute([$_POST['order_id'], $user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã hủy đơn hàng thành công!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                    
                case 'reorder':
                    if (empty($_POST['order_id'])) {
                        throw new Exception("Thiếu ID đơn hàng cần đặt lại.");
                    }
                    
                    // Get order items
                    $stmt = $pdo->prepare("
                        SELECT oi.*, p.is_active, p.stock_quantity 
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.product_id
                        WHERE oi.order_id = ? AND p.is_active = 1
                    ");
                    $stmt->execute([$_POST['order_id']]);
                    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($order_items)) {
                        throw new Exception("Không tìm thấy sản phẩm trong đơn hàng.");
                    }
                    
                    // Add items to cart
                    $added_count = 0;
                    foreach ($order_items as $item) {
                        // Check if product is still available
                        if ($item['is_active'] && $item['stock_quantity'] > 0) {
                            // Check if item already exists in cart
                            $stmt = $pdo->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                            $stmt->execute([$user['user_id'], $item['product_id']]);
                            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($existing) {
                                // Update quantity
                                $new_quantity = min($existing['quantity'] + $item['quantity'], $item['stock_quantity']);
                                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
                                $stmt->execute([$new_quantity, $existing['cart_id']]);
                            } else {
                                // Add new item
                                $quantity = min($item['quantity'], $item['stock_quantity']);
                                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                                $stmt->execute([$user['user_id'], $item['product_id'], $quantity]);
                            }
                            $added_count++;
                        }
                    }
                    
                    if ($added_count > 0) {
                        $_SESSION['success_message'] = "Đã thêm {$added_count} sản phẩm vào giỏ hàng!";
                    } else {
                        $_SESSION['error_message'] = "Không có sản phẩm nào có thể thêm vào giỏ hàng.";
                    }
                    
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Set page title
$page_title = 'Đơn Hàng Của Tôi';
$current_page = 'Đơn Hàng Của Tôi';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where_conditions = ["o.user_id = ?"];
$params = [$user['user_id']];

if (!empty($status_filter)) {
    $where_conditions[] = "o.order_status = ?";
    $params[] = $status_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(o.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(o.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = implode(' AND ', $where_conditions);

// Get user's orders
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("
        SELECT o.*, 
               a.recipient_name, a.phone, a.address_line1, a.address_line2, a.ward, a.district, a.city,
               COUNT(oi.order_item_id) as item_count,
               SUM(oi.total_price) as items_total
        FROM orders o
        LEFT JOIN addresses a ON o.address_id = a.address_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        WHERE $where_clause
        GROUP BY o.order_id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get order items for each order
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("
            SELECT oi.*, p.product_name, p.product_slug,
                   (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['order_id']]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Error fetching orders: " . $e->getMessage());
    $orders = [];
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

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="container mt-4">
        <div class="alert alert-danger">
            <?php 
            echo htmlspecialchars($_SESSION['error_message']);
            unset($_SESSION['error_message']);
            ?>
        </div>
    </div>
<?php endif; ?>

<!-- Orders Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $active_page = 'orders';
            include __DIR__ . '/../includes/components/sidebar-account.php'; 
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0 font-crimson fw-semibold">
                                <i class="fas fa-shopping-bag text-gold me-2"></i>
                                Đơn hàng của tôi
                                <span class="badge bg-gold text-white ms-2"><?= count($orders) ?></span>
                            </h5>
                            <?php require_once __DIR__ . '/../includes/config.php'; ?>
                            <a href="<?php echo SITE_URL; ?>/products" class="btn btn-outline-gold btn-sm">
                                <i class="fas fa-shopping-bag me-1"></i>Tiếp tục mua sắm
                            </a>
                        </div>
                        
                        <!-- Filter Form -->
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small">Trạng thái</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Chờ xử lý</option>
                                    <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                    <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>Đang xử lý</option>
                                    <option value="shipping" <?= $status_filter === 'shipping' ? 'selected' : '' ?>>Đang giao</option>
                                    <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Đã giao</option>
                                    <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Từ ngày</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($date_from) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Đến ngày</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($date_to) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-gold btn-sm">
                                        <i class="fas fa-search me-1"></i>Lọc
                                    </button>
                                    <a href="orders.php" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-times me-1"></i>Xóa
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if (empty($orders)): ?>
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                                </div>
                                <h5 class="font-crimson mb-3">Bạn chưa có đơn hàng nào</h5>
                                <p class="text-muted mb-4">Hãy khám phá và mua sắm những sản phẩm yến sào cao cấp</p>
                                <a href="<?php echo SITE_URL; ?>/products" class="btn btn-gold">
                                    <i class="fas fa-shopping-bag me-2"></i>Khám phá sản phẩm
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <div class="card border-0 shadow-sm mb-4 order-card">
                                    <div class="card-header bg-light">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <h6 class="mb-0 font-crimson fw-semibold me-3">
                                                        Đơn hàng #<?= htmlspecialchars($order['order_code']) ?>
                                                    </h6>
                                                    <span class="badge order-status-badge status-<?= $order['order_status'] ?>">
                                                        <?php
                                                        $status_labels = [
                                                            'pending' => 'Chờ xử lý',
                                                            'confirmed' => 'Đã xác nhận',
                                                            'processing' => 'Đang xử lý',
                                                            'shipping' => 'Đang giao',
                                                            'delivered' => 'Đã giao',
                                                            'cancelled' => 'Đã hủy'
                                                        ];
                                                        echo $status_labels[$order['order_status']] ?? $order['order_status'];
                                                        ?>
                                                    </span>
                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                                </small>
                                            </div>
                                            <div class="col-md-6 text-end">
                                                <div class="h6 text-gold fw-bold mb-1">
                                                    <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                                                </div>
                                                <small class="text-muted">
                                                    <?= $order['item_count'] ?> sản phẩm
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-body">
                                        <!-- Order Items -->
                                        <div class="row g-3 mb-4">
                                            <?php foreach ($order['items'] as $item): ?>
                                                <div class="col-md-6">
                                                    <div class="d-flex align-items-center p-3 border rounded">
                                                        <img src="<?= htmlspecialchars($item['main_image'] ?? '../assets/images/placeholder.jpg') ?>" 
                                                             alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                             class="img-fluid rounded me-3" 
                                                             style="width: 60px; height: 60px; object-fit: cover;">
                                                        <div class="flex-grow-1">
                                                            <h6 class="mb-1 font-crimson fw-semibold">
                                                                <a href="<?php echo SITE_URL; ?>/products/<?= $item['product_id'] ?>" 
                                                                   class="text-decoration-none text-dark">
                                                                    <?= htmlspecialchars($item['product_name']) ?>
                                                                </a>
                                                            </h6>
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <span class="text-muted small">
                                                                    Số lượng: <?= $item['quantity'] ?>
                                                                </span>
                                                                <span class="fw-semibold text-gold">
                                                                    <?= number_format($item['total_price'], 0, ',', '.') ?>₫
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <!-- Order Details -->
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6 class="font-crimson fw-semibold mb-3">
                                                    <i class="fas fa-info-circle text-primary me-2"></i>Thông tin đơn hàng
                                                </h6>
                                                <div class="mb-2">
                                                    <strong>Mã đơn hàng:</strong> <?= htmlspecialchars($order['order_code']) ?>
                                                </div>
                                                <div class="mb-2">
                                                    <strong>Phương thức thanh toán:</strong>
                                                    <?php
                                                    $payment_methods = [
                                                        'cod' => 'Thanh toán khi nhận hàng',
                                                        'bank_transfer' => 'Chuyển khoản ngân hàng',
                                                        'momo' => 'Ví MoMo',
                                                        'vnpay' => 'VNPay'
                                                    ];
                                                    echo $payment_methods[$order['payment_method']] ?? $order['payment_method'];
                                                    ?>
                                                </div>
                                                <div class="mb-2">
                                                    <strong>Trạng thái thanh toán:</strong>
                                                    <span class="badge <?= $order['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning' ?>">
                                                        <?= $order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($order['customer_note'])): ?>
                                                    <div class="mb-2">
                                                        <strong>Ghi chú:</strong> <?= htmlspecialchars($order['customer_note']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <h6 class="font-crimson fw-semibold mb-3">
                                                    <i class="fas fa-truck text-success me-2"></i>Địa chỉ giao hàng
                                                </h6>
                                                <?php if (!empty($order['recipient_name'])): ?>
                                                    <div class="mb-2">
                                                        <strong><?= htmlspecialchars($order['recipient_name']) ?></strong>
                                                        <?php if (!empty($order['phone'])): ?>
                                                            <span class="ms-2"><?= htmlspecialchars($order['phone']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <?= htmlspecialchars($order['address_line1']) ?>
                                                        <?php if (!empty($order['address_line2'])): ?>
                                                            <br><?= htmlspecialchars($order['address_line2']) ?>
                                                        <?php endif; ?>
                                                        <br><?= htmlspecialchars($order['ward'] . ', ' . $order['district'] . ', ' . $order['city']) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-muted">Không có thông tin địa chỉ</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Order Summary -->
                                        <div class="row mt-4">
                                            <div class="col-md-8">
                                                <div class="bg-light p-3 rounded">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <span>Tạm tính:</span>
                                                        <span><?= number_format($order['subtotal'], 0, ',', '.') ?>₫</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <span>Phí vận chuyển:</span>
                                                        <span>
                                                            <?php if ($order['shipping_fee'] == 0): ?>
                                                                <span class="text-success">Miễn phí</span>
                                                            <?php else: ?>
                                                                <?= number_format($order['shipping_fee'], 0, ',', '.') ?>₫
                                                            <?php endif; ?>
                                                        </span>
                                                    </div>
                                                    <?php if ($order['discount_amount'] > 0): ?>
                                                        <div class="d-flex justify-content-between mb-2">
                                                            <span>Giảm giá:</span>
                                                            <span class="text-success">-<?= number_format($order['discount_amount'], 0, ',', '.') ?>₫</span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <hr>
                                                    <div class="d-flex justify-content-between">
                                                        <strong>Tổng cộng:</strong>
                                                        <strong class="text-gold"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="d-grid gap-2">
                                                    <?php if ($order['order_status'] === 'pending'): ?>
                                                        <button type="button" class="btn btn-outline-danger btn-sm cancel-order-btn" 
                                                                data-order-id="<?= $order['order_id'] ?>">
                                                            <i class="fas fa-times me-2"></i>Hủy đơn hàng
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (in_array($order['order_status'], ['delivered', 'cancelled'])): ?>
                                                        <button type="button" class="btn btn-outline-primary btn-sm reorder-btn" 
                                                                data-order-id="<?= $order['order_id'] ?>">
                                                            <i class="fas fa-redo me-2"></i>Đặt lại
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <a href="<?php echo SITE_URL; ?>/products/<?= $order['items'][0]['product_id'] ?? '' ?>" 
                                                       class="btn btn-outline-gold btn-sm">
                                                        <i class="fas fa-eye me-2"></i>Xem sản phẩm
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="cancelOrderModalLabel">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Xác nhận hủy đơn hàng
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có chắc chắn muốn hủy đơn hàng này?</p>
                <p class="text-muted small mt-2">Hành động này không thể hoàn tác.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline" id="cancelOrderForm">
                    <input type="hidden" name="action" value="cancel_order">
                    <input type="hidden" name="order_id" id="cancel_order_id" value="">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>Hủy đơn hàng
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Reorder Modal -->
<div class="modal fade" id="reorderModal" tabindex="-1" aria-labelledby="reorderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="reorderModalLabel">
                    <i class="fas fa-redo text-primary me-2"></i>
                    Đặt lại đơn hàng
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn có muốn thêm các sản phẩm từ đơn hàng này vào giỏ hàng?</p>
                <p class="text-muted small mt-2">Các sản phẩm còn hàng sẽ được thêm vào giỏ hàng.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="post" action="" class="d-inline" id="reorderForm">
                    <input type="hidden" name="action" value="reorder">
                    <input type="hidden" name="order_id" id="reorder_order_id" value="">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-redo me-2"></i>Đặt lại
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cancel order button click handler
    document.querySelectorAll('.cancel-order-btn').forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.dataset.orderId;
            document.getElementById('cancel_order_id').value = orderId;
            
            const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
            modal.show();
        });
    });
    
    // Reorder button click handler
    document.querySelectorAll('.reorder-btn').forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.dataset.orderId;
            document.getElementById('reorder_order_id').value = orderId;
            
            const modal = new bootstrap.Modal(document.getElementById('reorderModal'));
            modal.show();
        });
    });
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<style>
/* Orders Section Styles */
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

.order-card {
    transition: all 0.3s ease;
    border-radius: 10px;
    margin-bottom: 1.5rem;
}

.order-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

/* Order Status Badges */
.order-status-badge {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.5rem 0.75rem;
    border-radius: 20px;
}

.status-pending {
    background-color: #ffc107;
    color: #000;
}

.status-confirmed {
    background-color: #17a2b8;
    color: #fff;
}

.status-processing {
    background-color: #007bff;
    color: #fff;
}

.status-shipping {
    background-color: #6f42c1;
    color: #fff;
}

.status-delivered {
    background-color: #28a745;
    color: #fff;
}

.status-cancelled {
    background-color: #dc3545;
    color: #fff;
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

/* Responsive Design */
@media (max-width: 992px) {
    .order-card .row > div {
        margin-bottom: 1rem;
    }
}

@media (max-width: 768px) {
    .order-card {
        margin-bottom: 1rem;
    }
    
    .order-card .card-body {
        padding: 1rem;
    }
    
    .d-flex.justify-content-between {
        flex-direction: column;
        align-items: flex-start !important;
    }
    
    .text-end {
        text-align: left !important;
        margin-top: 1rem;
    }
}

@media (max-width: 576px) {
    .order-card .row {
        flex-direction: column;
    }
    
    .order-card .col-md-6 {
        width: 100%;
        margin-bottom: 1rem;
    }
    
    .d-grid {
        gap: 0.5rem !important;
    }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
