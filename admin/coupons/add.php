<?php
/**
 * Add Coupon
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

$success_message = '';
$error_message = '';
$form_data = [
    'coupon_code' => '',
    'coupon_name' => '',
    'discount_type' => 'percentage',
    'discount_value' => '',
    'min_order_amount' => '0',
    'usage_limit' => '',
    'valid_from' => '',
    'valid_to' => '',
    'is_active' => 1
];

// Handle form submission (before header output)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'coupon_code' => strtoupper(trim($_POST['coupon_code'] ?? '')),
        'coupon_name' => trim($_POST['coupon_name'] ?? ''),
        'discount_type' => $_POST['discount_type'] ?? 'percentage',
        'discount_value' => (float)($_POST['discount_value'] ?? 0),
        'min_order_amount' => (float)($_POST['min_order_amount'] ?? 0),
        'usage_limit' => !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null,
        'valid_from' => !empty($_POST['valid_from']) ? date('Y-m-d H:i:s', strtotime($_POST['valid_from'])) : null,
        'valid_to' => !empty($_POST['valid_to']) ? date('Y-m-d H:i:s', strtotime($_POST['valid_to'])) : null,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Validation
    $errors = [];
    
    if (empty($form_data['coupon_code'])) {
        $errors[] = 'Vui lòng nhập mã code.';
    }
    
    if (empty($form_data['coupon_name'])) {
        $errors[] = 'Vui lòng nhập tên mã giảm giá.';
    }
    
    if ($form_data['discount_value'] <= 0) {
        $errors[] = 'Vui lòng nhập giá trị giảm giá hợp lệ.';
    }
    
    if ($form_data['discount_type'] === 'percentage' && $form_data['discount_value'] > 100) {
        $errors[] = 'Phần trăm giảm giá không được vượt quá 100%.';
    }
    
    // Check coupon code uniqueness
    if (!empty($form_data['coupon_code'])) {
        $check_code = $db->prepare("SELECT COUNT(*) as count FROM coupons WHERE coupon_code = :code");
        $check_code->execute(['code' => $form_data['coupon_code']]);
        if ($check_code->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
            $errors[] = 'Mã code đã được sử dụng. Vui lòng chọn mã khác.';
        }
    }
    
    // Validate dates
    if (!empty($form_data['valid_from']) && !empty($form_data['valid_to'])) {
        if (strtotime($form_data['valid_from']) >= strtotime($form_data['valid_to'])) {
            $errors[] = 'Ngày bắt đầu phải nhỏ hơn ngày kết thúc.';
        }
    }
    
    if (empty($errors)) {
        try {
            $insert_query = "INSERT INTO coupons (
                coupon_code, coupon_name, discount_type, discount_value, 
                min_order_amount, usage_limit, valid_from, valid_to, is_active
            ) VALUES (
                :coupon_code, :coupon_name, :discount_type, :discount_value,
                :min_order_amount, :usage_limit, :valid_from, :valid_to, :is_active
            )";
            
            $stmt = $db->prepare($insert_query);
            $stmt->execute([
                ':coupon_code' => $form_data['coupon_code'],
                ':coupon_name' => $form_data['coupon_name'],
                ':discount_type' => $form_data['discount_type'],
                ':discount_value' => $form_data['discount_value'],
                ':min_order_amount' => $form_data['min_order_amount'],
                ':usage_limit' => $form_data['usage_limit'],
                ':valid_from' => $form_data['valid_from'],
                ':valid_to' => $form_data['valid_to'],
                ':is_active' => $form_data['is_active']
            ]);
            
            header('Location: edit.php?id=' . $db->lastInsertId() . '&success=created');
            exit;
            
        } catch (PDOException $e) {
            error_log("Add Coupon Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi thêm mã giảm giá. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Set page title and breadcrumbs
$page_title = 'Thêm Mã Giảm Giá Mới';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Mã Giảm Giá'],
    ['url' => 'add.php', 'label' => 'Thêm Mới']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="couponForm">
    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Cơ Bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mã Code <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="coupon_code" 
                               required
                               placeholder="VD: SALE50, WELCOME10"
                               value="<?php echo htmlspecialchars($form_data['coupon_code']); ?>"
                               style="text-transform: uppercase;">
                        <small class="text-muted">Mã code sẽ được chuyển thành chữ in hoa</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Mã Giảm Giá <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="coupon_name" 
                               required
                               placeholder="VD: Giảm giá 50% cho đơn hàng đầu tiên"
                               value="<?php echo htmlspecialchars($form_data['coupon_name']); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Loại Giảm Giá <span class="text-danger">*</span></label>
                            <select name="discount_type" class="form-select" required id="discount_type">
                                <option value="percentage" <?php echo $form_data['discount_type'] === 'percentage' ? 'selected' : ''; ?>>Phần trăm (%)</option>
                                <option value="fixed_amount" <?php echo $form_data['discount_type'] === 'fixed_amount' ? 'selected' : ''; ?>>Số tiền cố định (₫)</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Giá Trị Giảm Giá <span class="text-danger">*</span></label>
                            <input type="number" 
                                   class="form-control" 
                                   name="discount_value" 
                                   required
                                   step="0.01"
                                   min="0"
                                   id="discount_value"
                                   placeholder="<?php echo $form_data['discount_type'] === 'percentage' ? 'VD: 50' : 'VD: 50000'; ?>"
                                   value="<?php echo $form_data['discount_value']; ?>">
                            <small class="text-muted" id="discount_hint">
                                <?php echo $form_data['discount_type'] === 'percentage' ? 'Nhập phần trăm (0-100)' : 'Nhập số tiền giảm (₫)'; ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Đơn Hàng Tối Thiểu</label>
                        <input type="number" 
                               class="form-control" 
                               name="min_order_amount" 
                               step="0.01"
                               min="0"
                               placeholder="0"
                               value="<?php echo $form_data['min_order_amount']; ?>">
                        <small class="text-muted">Để 0 hoặc trống nếu không có yêu cầu</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Giới Hạn Sử Dụng</label>
                        <input type="number" 
                               class="form-control" 
                               name="usage_limit" 
                               min="1"
                               placeholder="Không giới hạn"
                               value="<?php echo $form_data['usage_limit']; ?>">
                        <small class="text-muted">Để trống nếu không giới hạn số lần sử dụng</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Validity Period -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thời Hạn</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ngày Bắt Đầu</label>
                        <input type="datetime-local" 
                               class="form-control" 
                               name="valid_from"
                               value="<?php echo !empty($form_data['valid_from']) ? date('Y-m-d\TH:i', strtotime($form_data['valid_from'])) : ''; ?>">
                        <small class="text-muted">Để trống nếu có hiệu lực ngay</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ngày Kết Thúc</label>
                        <input type="datetime-local" 
                               class="form-control" 
                               name="valid_to"
                               value="<?php echo !empty($form_data['valid_to']) ? date('Y-m-d\TH:i', strtotime($form_data['valid_to'])) : ''; ?>">
                        <small class="text-muted">Để trống nếu không hết hạn</small>
                    </div>
                </div>
            </div>
            
            <!-- Status -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Trạng Thái</h5>
                </div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" 
                               type="checkbox" 
                               name="is_active" 
                               id="is_active"
                               <?php echo $form_data['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">
                            Kích hoạt mã giảm giá
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Lưu Mã Giảm Giá
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Hủy
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
// Update discount hint and placeholder when discount type changes
document.getElementById('discount_type').addEventListener('change', function() {
    const discountType = this.value;
    const discountValue = document.getElementById('discount_value');
    const discountHint = document.getElementById('discount_hint');
    
    if (discountType === 'percentage') {
        discountValue.setAttribute('max', '100');
        discountHint.textContent = 'Nhập phần trăm (0-100)';
        discountValue.placeholder = 'VD: 50';
    } else {
        discountValue.removeAttribute('max');
        discountHint.textContent = 'Nhập số tiền giảm (₫)';
        discountValue.placeholder = 'VD: 50000';
    }
});

// Auto uppercase coupon code
document.querySelector('input[name="coupon_code"]').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

