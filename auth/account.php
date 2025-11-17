<?php
// Include authentication functions
require_once __DIR__ . '/auth.php';

// Require login
requireLogin();

// Xử lý cập nhật thông tin tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $gender = $_POST['gender'] ?? null;
    
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, date_of_birth = ?, gender = ? WHERE user_id = ?");
        $success = $stmt->execute([$first_name, $last_name, $phone, $date_of_birth, $gender, $_SESSION['user_id']]);
        
        if ($success) {
            // Cập nhật lại thông tin người dùng trong session
            $user = getCurrentUser(true); // true để làm mới dữ liệu từ database
            $_SESSION['success'] = 'Cập nhật thông tin thành công!';
            header('Location: account.php');
            exit();
        } else {
            $error = 'Có lỗi xảy ra khi cập nhật thông tin. Vui lòng thử lại.';
        }
    } catch (PDOException $e) {
        error_log("Error updating user profile: " . $e->getMessage());
        $error = 'Có lỗi xảy ra: ' . $e->getMessage();
    }
}

// Get current user data with additional information
$user = getCurrentUser();
if (!$user) {
    header('Location: login.php');
    exit();
}

// Get user's default address
$default_address = [];
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? AND is_default = 1 LIMIT 1");
    $stmt->execute([$user['user_id']]);
    $default_address = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    error_log("Error fetching user address: " . $e->getMessage());
}

// Get user's recent orders
$recent_orders = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 2");
    $stmt->execute([$user['user_id']]);
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching recent orders: " . $e->getMessage());
}

// Format user data
$full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$join_date = $user['created_at'] ?? date('Y-m-d H:i:s');
$loyalty_points = $user['loyalty_points'] ?? 0;

// Set page title
$page_title = 'Tài Khoản';
$current_page = 'Tài Khoản';
$page_subtitle = 'Quản lý tài khoản của bạn';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';
?>

<!-- Account Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            // Pass the active page to the sidebar component
            $active_page = 'account';
            include __DIR__ . '/../includes/components/sidebar-account.php';
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 font-crimson fw-semibold">Thông tin tài khoản</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="profileForm">
    <input type="hidden" name="update_profile" value="1">
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Họ</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" name="last_name" id="last_name" disabled required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tên</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" name="first_name" id="first_name" disabled required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Số điện thoại</label>
                                    <input type="tel" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" name="phone" id="phone" disabled>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Ngày sinh</label>
                                    <input type="date" class="form-control" value="<?php echo !empty($user['date_of_birth']) ? date('Y-m-d', strtotime($user['date_of_birth'])) : ''; ?>" name="date_of_birth" id="date_of_birth" disabled>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Giới tính</label>
                                    <div class="d-flex">
                                        <div class="form-check me-4">
                                            <input class="form-check-input gender-radio" type="radio" name="gender" id="male" value="male" <?php echo ($user['gender'] ?? '') === 'male' ? 'checked' : ''; ?> disabled>
                                            <label class="form-check-label" for="male">
                                                Nam
                                            </label>
                                        </div>
                                        <div class="form-check me-4">
                                            <input class="form-check-input gender-radio" type="radio" name="gender" id="female" value="female" <?php echo ($user['gender'] ?? '') === 'female' ? 'checked' : ''; ?> disabled>
                                            <label class="form-check-label" for="female">
                                                Nữ
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input gender-radio" type="radio" name="gender" id="other" value="other" <?php echo !in_array(($user['gender'] ?? ''), ['male', 'female']) ? 'checked' : ''; ?> disabled>
                                            <label class="form-check-label" for="other">
                                                Khác
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-gold" id="editProfileBtn">
                                <i class="fas fa-edit me-2"></i>Chỉnh sửa thông tin
                            </button>
                            <button type="submit" class="btn btn-gold d-none" id="saveProfileBtn" name="save_profile">
                                <i class="fas fa-save me-2"></i>Lưu thay đổi
                            </button>
                            <button type="button" class="btn btn-outline-secondary ms-2 d-none" id="cancelEditBtn">
                                Hủy
                            </button>
                        </form>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0 font-crimson fw-semibold">Địa chỉ mặc định</h6>
                                    <a href="addresses.php" class="text-gold small">Thay đổi</a>
                                </div>
                                <?php if (!empty($default_address)): ?>
                                    <div class="address-details">
                                        <p class="mb-1"><strong><?php echo htmlspecialchars(($default_address['first_name'] ?? '') . ' ' . ($default_address['last_name'] ?? '')); ?></strong></p>
                                        <p class="mb-1 small"><?php echo htmlspecialchars($default_address['address_line1'] ?? ''); ?></p>
                                        <?php if (!empty($default_address['address_line2'])): ?>
                                            <p class="mb-1 small"><?php echo htmlspecialchars($default_address['address_line2']); ?></p>
                                        <?php endif; ?>
                                        <p class="mb-1 small">
                                            <?php 
                                            $city = $default_address['city'] ?? '';
                                            $state = $default_address['state'] ?? '';
                                            $postal_code = $default_address['postal_code'] ?? '';
                                            $country = $default_address['country'] ?? '';
                                            
                                            $address_parts = array_filter([$city, $state, $postal_code, $country]);
                                            echo htmlspecialchars(implode(', ', $address_parts));
                                            ?>
                                        </p>
                                        <?php if (!empty($default_address['phone'])): ?>
                                            <p class="mb-0 small">Điện thoại: <?php echo htmlspecialchars($default_address['phone']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-3">
                                        <p class="text-muted small mb-2">Bạn chưa có địa chỉ mặc định</p>
                                        <a href="addresses.php" class="btn btn-sm btn-outline-gold">Thêm địa chỉ</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0 font-crimson fw-semibold">Đơn hàng gần đây</h6>
                                    <a href="orders.php" class="text-gold small">Xem tất cả</a>
                                </div>
                                <?php if (!empty($recent_orders)): ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <div class="order-item <?php echo $order !== end($recent_orders) ? 'border-bottom pb-3 mb-3' : ''; ?>">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span class="small">Mã đơn hàng: <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="text-gold">#<?php echo $order['order_number']; ?></a></span>
                                                <?php
                                                $status_class = '';
                                                switch (strtolower($order['status'])) {
                                                    case 'completed':
                                                    case 'delivered':
                                                        $status_class = 'bg-success bg-opacity-10 text-success';
                                                        break;
                                                    case 'shipped':
                                                    case 'processing':
                                                        $status_class = 'bg-warning bg-opacity-10 text-warning';
                                                        break;
                                                    case 'cancelled':
                                                    case 'declined':
                                                        $status_class = 'bg-danger bg-opacity-10 text-danger';
                                                        break;
                                                    default:
                                                        $status_class = 'bg-secondary bg-opacity-10 text-secondary';
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </div>
                                            <p class="small text-muted mb-1">Ngày đặt: <?php echo date('d/m/Y', strtotime($order['order_date'])); ?></p>
                                            <p class="small <?php echo $order !== end($recent_orders) ? 'mb-1' : 'mb-0'; ?>">
                                                Tổng tiền: <span class="fw-semibold"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>₫</span>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3">
                                        <p class="text-muted small mb-2">Bạn chưa có đơn hàng nào</p>
                                        <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-sm btn-outline-gold">Mua sắm ngay</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    /* Account Section Styles */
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
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .list-group-item {
        border: none;
        padding: 12px 20px;
        color: #333;
        border-left: 3px solid transparent;
    }

    .list-group-item:hover, .list-group-item.active {
        background-color: rgba(212, 175, 55, 0.1);
        color: var(--primary-gold);
        border-left-color: var(--primary-gold);
    }

    .list-group-item i {
        width: 20px;
        text-align: center;
    }

    .progress {
        border-radius: 10px;
        background-color: #f0f0f0;
    }

    .progress-bar {
        background-color: var(--primary-gold);
    }

    .address-details {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 8px;
        font-size: 0.9rem;
    }

    .order-item {
        padding-bottom: 15px;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
    }

    .order-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .badge {
        font-weight: 500;
        padding: 5px 10px;
        border-radius: 4px;
    }
</style>

<script>
    // Enable form editing
    document.addEventListener('DOMContentLoaded', function() {
        const editBtn = document.getElementById('editProfileBtn');
        const saveBtn = document.getElementById('saveProfileBtn');
        const cancelBtn = document.getElementById('cancelEditBtn');
        const formInputs = document.querySelectorAll('form input:not([type="radio"])');
        const radioInputs = document.querySelectorAll('form input[type="radio"]');
        
        if (editBtn) {
            editBtn.addEventListener('click', function() {
                // Enable all inputs
                formInputs.forEach(input => {
                    input.disabled = false;
                });
                
                // Enable radio buttons
                radioInputs.forEach(radio => {
                    radio.disabled = false;
                });
                
                // Toggle buttons
                editBtn.classList.add('d-none');
                saveBtn.classList.remove('d-none');
                cancelBtn.classList.remove('d-none');
            });
        }
        
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                // Disable all inputs
                formInputs.forEach(input => {
                    input.disabled = true;
                });
                
                // Disable radio buttons
                radioInputs.forEach(radio => {
                    radio.disabled = true;
                });
                
                // Reset form if needed
                // form.reset();
                
                // Toggle buttons
                editBtn.classList.remove('d-none');
                saveBtn.classList.add('d-none');
                cancelBtn.classList.add('d-none');
            });
        }
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
</script>

<?php
// Include footer
include '../includes/footer.php';
?>
