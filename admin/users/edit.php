<?php
/**
 * Edit User
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Sửa Thông Tin Người Dùng';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Người Dùng'],
    ['url' => 'edit.php', 'label' => 'Sửa']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get user ID
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get user
try {
    $stmt = $db->prepare("SELECT *, COALESCE(role, 'user') as role FROM users WHERE user_id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Edit User Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'date_of_birth' => !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null,
        'gender' => $_POST['gender'] ?? null,
        'avatar_url' => trim($_POST['avatar_url'] ?? ''),
        'loyalty_points' => (int)($_POST['loyalty_points'] ?? 0),
        'user_level' => $_POST['user_level'] ?? 'bronze',
        'email_verified' => isset($_POST['email_verified']) ? 1 : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Only super_admin can change role
    if (isset($_POST['role']) && ($_SESSION['admin_role'] ?? '') === 'super_admin') {
        $form_data['role'] = $_POST['role'];
    }
    
    // Validation
    $errors = [];
    
    if (empty($form_data['first_name'])) {
        $errors[] = 'Vui lòng nhập tên.';
    }
    
    if (empty($form_data['last_name'])) {
        $errors[] = 'Vui lòng nhập họ.';
    }
    
    if (empty($form_data['email'])) {
        $errors[] = 'Vui lòng nhập email.';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    
    // Check email uniqueness (excluding current user)
    if (!empty($form_data['email'])) {
        $check_email = $db->prepare("SELECT COUNT(*) as count FROM users WHERE email = :email AND user_id != :user_id");
        $check_email->execute(['email' => $form_data['email'], 'user_id' => $user_id]);
        if ($check_email->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
            $errors[] = 'Email đã được sử dụng bởi người dùng khác.';
        }
    }
    
    if (empty($errors)) {
        try {
            // Build update query
            $update_fields = [
                'first_name = :first_name',
                'last_name = :last_name',
                'email = :email',
                'phone = :phone',
                'date_of_birth = :date_of_birth',
                'gender = :gender',
                'avatar_url = :avatar_url',
                'loyalty_points = :loyalty_points',
                'user_level = :user_level',
                'email_verified = :email_verified',
                'is_active = :is_active'
            ];
            
            $update_params = [
                ':first_name' => $form_data['first_name'],
                ':last_name' => $form_data['last_name'],
                ':email' => $form_data['email'],
                ':phone' => $form_data['phone'] ?: null,
                ':date_of_birth' => $form_data['date_of_birth'] ?: null,
                ':gender' => $form_data['gender'] ?: null,
                ':avatar_url' => $form_data['avatar_url'] ?: null,
                ':loyalty_points' => $form_data['loyalty_points'],
                ':user_level' => $form_data['user_level'],
                ':email_verified' => $form_data['email_verified'],
                ':is_active' => $form_data['is_active'],
                ':user_id' => $user_id
            ];
            
            // Add role if super_admin
            if (isset($form_data['role']) && ($_SESSION['admin_role'] ?? '') === 'super_admin') {
                $update_fields[] = 'role = :role';
                $update_params[':role'] = $form_data['role'];
            }
            
            $update_query = "UPDATE users SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE user_id = :user_id";
            
            $stmt = $db->prepare($update_query);
            $stmt->execute($update_params);
            
            $success_message = 'Đã cập nhật thông tin người dùng thành công!';
            $user = array_merge($user, $form_data);
            
        } catch (PDOException $e) {
            error_log("Update User Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi cập nhật thông tin. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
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
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="userForm">
    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Cơ Bản</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Họ <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   name="last_name" 
                                   required
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tên <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   name="first_name" 
                                   required
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" 
                               class="form-control" 
                               name="email" 
                               required
                               value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Điện Thoại</label>
                        <input type="text" 
                               class="form-control" 
                               name="phone"
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Ngày Sinh</label>
                            <input type="date" 
                                   class="form-control" 
                                   name="date_of_birth"
                                   value="<?php echo !empty($user['date_of_birth']) ? date('Y-m-d', strtotime($user['date_of_birth'])) : ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Giới Tính</label>
                            <select name="gender" class="form-select">
                                <option value="">Chọn giới tính...</option>
                                <option value="male" <?php echo ($user['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Nam</option>
                                <option value="female" <?php echo ($user['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Nữ</option>
                                <option value="other" <?php echo ($user['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Khác</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Avatar URL</label>
                        <input type="url" 
                               class="form-control" 
                               name="avatar_url"
                               placeholder="https://example.com/avatar.jpg"
                               value="<?php echo htmlspecialchars($user['avatar_url'] ?? ''); ?>">
                        <?php if (!empty($user['avatar_url'])): ?>
                            <div class="mt-2">
                                <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" 
                                     alt="Avatar" 
                                     style="max-width: 100px; max-height: 100px; object-fit: cover; border-radius: 4px;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Account Status -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Trạng Thái Tài Khoản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   name="is_active" 
                                   id="is_active"
                                   <?php echo ($user['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Kích hoạt tài khoản
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   name="email_verified" 
                                   id="email_verified"
                                   <?php echo ($user['email_verified'] ?? 0) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="email_verified">
                                Email đã xác thực
                            </label>
                        </div>
                    </div>
                    
                    <?php if (($_SESSION['admin_role'] ?? '') === 'super_admin'): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Vai Trò</label>
                            <select name="role" class="form-select">
                                <option value="user" <?php echo ($user['role'] ?? 'user') === 'user' ? 'selected' : ''; ?>>Người dùng</option>
                                <option value="admin" <?php echo in_array(strtolower($user['role'] ?? 'user'), ['admin', 'super_admin']) ? 'selected' : ''; ?>>Quản trị</option>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Vai Trò</label>
                            <input type="text" 
                                   class="form-control" 
                                   value="<?php echo in_array(strtolower($user['role'] ?? 'user'), ['admin', 'super_admin']) ? 'Admin' : 'User'; ?>" 
                                   disabled>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Loyalty & Level -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Tích Lũy & Cấp Độ</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Điểm Tích Lũy</label>
                        <input type="number" 
                               class="form-control" 
                               name="loyalty_points"
                               min="0"
                               value="<?php echo $user['loyalty_points'] ?? 0; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Cấp Độ</label>
                        <select name="user_level" class="form-select">
                            <option value="bronze" <?php echo ($user['user_level'] ?? 'bronze') === 'bronze' ? 'selected' : ''; ?>>Đồng</option>
                            <option value="silver" <?php echo ($user['user_level'] ?? 'bronze') === 'silver' ? 'selected' : ''; ?>>Bạc</option>
                            <option value="gold" <?php echo ($user['user_level'] ?? 'bronze') === 'gold' ? 'selected' : ''; ?>>Vàng</option>
                            <option value="platinum" <?php echo ($user['user_level'] ?? 'bronze') === 'platinum' ? 'selected' : ''; ?>>Bạch Kim</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Cập Nhật
                    </button>
                    <a href="view.php?id=<?php echo $user['user_id']; ?>" class="btn btn-outline-secondary w-100 mb-2">
                        <i class="fas fa-eye me-2"></i>Xem Chi Tiết
                    </a>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Quay Lại
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

