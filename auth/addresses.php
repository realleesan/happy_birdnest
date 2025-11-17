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
                case 'add':
                case 'edit':
                    // Validate required fields
                    $required = ['recipient_name', 'phone', 'address_line1', 'district', 'city'];
                    foreach ($required as $field) {
                        if (empty($_POST[$field])) {
                            throw new Exception("Vui lòng điền đầy đủ thông tin bắt buộc.");
                        }
                    }

                    // Prepare address data
                    $address = [
                        'user_id' => $user['user_id'],
                        'recipient_name' => trim($_POST['recipient_name']),
                        'phone' => trim($_POST['phone']),
                        'address_line1' => trim($_POST['address_line1']),
                        'address_line2' => isset($_POST['address_line2']) ? trim($_POST['address_line2']) : null,
                        'ward' => isset($_POST['ward']) ? trim($_POST['ward']) : null,
                        'district' => trim($_POST['district']),
                        'city' => trim($_POST['city']),
                        'is_default' => isset($_POST['is_default']) ? 1 : 0
                    ];

                    // If setting as default, unset default status from other addresses
                    if ($address['is_default']) {
                        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);
                    }

                    if ($_POST['action'] === 'add') {
                        // Add new address
                        $fields = array_keys($address);
                        $placeholders = ':' . implode(', :', $fields);
                        $quotedFields = array_map(function($field) {
                            return "`" . trim($field) . "`";
                        }, $fields);
                        $sql = "INSERT INTO addresses (" . implode(', ', $quotedFields) . ") VALUES ($placeholders)";
                    } else {
                        // Update existing address
                        if (empty($_POST['address_id'])) {
                            throw new Exception("Thiếu ID địa chỉ cần cập nhật.");
                        }
                        $address['id'] = $_POST['address_id'];
                        
                        $updates = [];
                        foreach (array_keys($address) as $field) {
                            if ($field !== 'id') {
                                $updates[] = "`" . trim($field) . "` = :$field";
                            }
                        }
                        $sql = "UPDATE addresses SET " . implode(', ', $updates) . " WHERE address_id = :id AND user_id = :user_id";
                        $address['user_id'] = $user['user_id']; // Add user_id for WHERE clause
                        $address['id'] = $_POST['address_id']; // Add address_id for WHERE clause
                    }

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($address);
                    
                    $_SESSION['success_message'] = $_POST['action'] === 'add' ? 'Thêm địa chỉ thành công!' : 'Cập nhật địa chỉ thành công!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();

                case 'set_default':
                    if (empty($_POST['address_id'])) {
                        throw new Exception("Thiếu ID địa chỉ.");
                    }
                    
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    try {
                        // Unset default from all addresses
                        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);
                        
                        // Set new default
                        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE address_id = ? AND user_id = ?");
                        $stmt->execute([$_POST['address_id'], $user['user_id']]);
                        
                        $pdo->commit();
                        $_SESSION['success_message'] = 'Đã đặt địa chỉ mặc định thành công!';
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        throw $e;
                    }
                    
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();

                case 'delete':
                    if (empty($_POST['address_id'])) {
                        throw new Exception("Thiếu ID địa chỉ cần xóa.");
                    }
                    
                    // Check if this is the last address
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM addresses WHERE user_id = ?");
                    $stmt->execute([$user['user_id']]);
                    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    
                    if ($count <= 1) {
                        throw new Exception("Không thể xóa địa chỉ cuối cùng.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM addresses WHERE address_id = ? AND user_id = ?");
                    $stmt->execute([$_POST['address_id'], $user['user_id']]);
                    
                    $_SESSION['success_message'] = 'Đã xóa địa chỉ thành công!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Set page title
$page_title = 'Sổ Địa Chỉ';
$current_page = 'Sổ Địa Chỉ';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Get user's addresses
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, address_id DESC");
    $stmt->execute([$user['user_id']]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching addresses: " . $e->getMessage());
    $addresses = [];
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

<!-- Addresses Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            $active_page = 'addresses';
            include __DIR__ . '/../includes/components/sidebar-account.php'; 
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 font-crimson fw-semibold">Sổ địa chỉ</h5>
                        <button type="button" class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                            <i class="fas fa-plus me-2"></i>Thêm địa chỉ mới
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($addresses)): ?>
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-map-marker-alt fa-4x text-muted mb-3"></i>
                                </div>
                                <h5 class="font-crimson mb-3">Bạn chưa có địa chỉ nào</h5>
                                <p class="text-muted mb-4">Thêm địa chỉ để trải nghiệm mua sắm thuận tiện hơn</p>
                                <button type="button" class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                                    <i class="fas fa-plus me-2"></i>Thêm địa chỉ mới
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($addresses as $address): ?>
                                    <div class="col-md-6">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body p-4">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <h6 class="mb-0 font-crimson fw-semibold">
                                                        Địa chỉ giao hàng
                                                        <?php if (!empty($address['is_default'])): ?>
                                                            <span class="badge bg-gold text-white ms-2">Mặc định</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-link text-muted p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <button class="dropdown-item edit-address" 
                                                                        data-id="<?php echo $address['address_id']; ?>"
                                                                        data-recipientname="<?php echo htmlspecialchars($address['recipient_name']); ?>"
                                                                        data-phone="<?php echo htmlspecialchars($address['phone']); ?>"
                                                                        data-address1="<?php echo htmlspecialchars($address['address_line1']); ?>"
                                                                        data-address2="<?php echo htmlspecialchars($address['address_line2'] ?? ''); ?>"
                                                                        data-ward="<?php echo htmlspecialchars($address['ward'] ?? ''); ?>"
                                                                        data-district="<?php echo htmlspecialchars($address['district']); ?>"
                                                                        data-city="<?php echo htmlspecialchars($address['city']); ?>"
                                                                        data-isdefault="<?php echo $address['is_default'] ? '1' : '0'; ?>">
                                                                    <i class="fas fa-edit me-2"></i> Chỉnh sửa
                                                                </button>
                                                            </li>
                                                            <?php if (!$address['is_default']): ?>
                                                                <li>
                                                                    <form method="post" action="" class="set-default-form">
                                                                        <input type="hidden" name="action" value="set_default">
                                                                        <input type="hidden" name="address_id" value="<?php echo $address['address_id']; ?>">
                                                                        <button type="submit" class="dropdown-item">
                                                                            <i class="fas fa-check-circle me-2"></i> Đặt làm mặc định
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            <?php endif; ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <form method="post" action="" class="delete-address-form" onsubmit="return confirm('Bạn có chắc chắn muốn xóa địa chỉ này?');">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="address_id" value="<?php echo $address['address_id']; ?>">
                                                                    <button type="submit" class="dropdown-item text-danger">
                                                                        <i class="fas fa-trash-alt me-2"></i> Xóa
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <div class="address-details">
                                                    <p class="mb-1">
                                                        <strong><?php echo htmlspecialchars($address['recipient_name']); ?></strong>
                                                        <?php if (!empty($address['phone'])): ?>
                                                            <span class="ms-2"><?php echo htmlspecialchars($address['phone']); ?></span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <p class="mb-1 small"><?php echo htmlspecialchars($address['address_line1']); ?></p>
                                                    <?php if (!empty($address['address_line2'])): ?>
                                                        <p class="mb-1 small"><?php echo htmlspecialchars($address['address_line2']); ?></p>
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

<!-- Add/Edit Address Modal -->
<div class="modal fade" id="addAddressModal" tabindex="-1" aria-labelledby="addAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-crimson" id="addAddressModalLabel">Thêm địa chỉ mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addressForm" method="post" action="">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="address_id" id="edit_address_id" value="">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="recipient_name" class="form-label">Tên người nhận <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="recipient_name" name="recipient_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="phone" name="phone" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address_line1" class="form-label">Địa chỉ dòng 1 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="address_line1" name="address_line1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address_line2" class="form-label">Địa chỉ dòng 2</label>
                        <input type="text" class="form-control" id="address_line2" name="address_line2">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ward" class="form-label">Phường/Xã</label>
                            <input type="text" class="form-control" id="ward" name="ward">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="district" class="form-label">Quận/Huyện <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="district" name="district" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="city" class="form-label">Thành phố <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="city" name="city" required>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1">
                        <label class="form-check-label" for="is_default">
                            Đặt làm địa chỉ mặc định
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-gold">Lưu địa chỉ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit address button click handler
    document.querySelectorAll('.edit-address').forEach(button => {
        button.addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('addAddressModal'));
            const form = document.getElementById('addressForm');
            
            // Set form action to edit
            form.querySelector('input[name="action"]').value = 'edit';
            form.querySelector('#edit_address_id').value = this.dataset.id;
            
            // Set form values
            document.getElementById('recipient_name').value = this.dataset.recipientname || '';
            document.getElementById('phone').value = this.dataset.phone || '';
            document.getElementById('address_line1').value = this.dataset.address1 || '';
            document.getElementById('address_line2').value = this.dataset.address2 || '';
            document.getElementById('ward').value = this.dataset.ward || '';
            document.getElementById('district').value = this.dataset.district || '';
            document.getElementById('city').value = this.dataset.city || '';
            document.getElementById('is_default').checked = this.dataset.isdefault === '1';
            
            // Update modal title
            document.getElementById('addAddressModalLabel').textContent = 'Chỉnh sửa địa chỉ';
            
            // Show modal
            modal.show();
        });
    });
    
    // Reset form when adding new address
    document.getElementById('addAddressModal').addEventListener('show.bs.modal', function(event) {
        if (!event.relatedTarget) {
            const form = document.getElementById('addressForm');
            form.reset();
            form.querySelector('input[name="action"]').value = 'add';
            form.querySelector('#edit_address_id').value = '';
            document.getElementById('addAddressModalLabel').textContent = 'Thêm địa chỉ mới';
            // Reset form values
            document.getElementById('is_default').checked = false;
        }
    });
    
    // Reset form when modal is hidden
    document.getElementById('addAddressModal').addEventListener('hidden.bs.modal', function () {
        const form = document.getElementById('addressForm');
        form.reset();
        document.getElementById('edit_address_id').value = '';
        document.getElementById('addAddressModalLabel').textContent = 'Thêm địa chỉ mới';
        form.querySelector('input[name="action"]').value = 'add';
        
        // Clear any validation errors
        const errorMessages = form.querySelectorAll('.is-invalid, .invalid-feedback');
        errorMessages.forEach(el => el.remove());
    });
    
    // Handle form submission
    document.getElementById('addressForm').addEventListener('submit', function(e) {
        // Add client-side validation here if needed
    });
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>