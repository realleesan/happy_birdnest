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

// Initialize variables
$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Vui lòng điền đầy đủ thông tin.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Mật khẩu mới không khớp.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } else {
        try {
            $pdo = getConnection();
            
            // Verify current password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && password_verify($current_password, $result['password_hash'])) {
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update password
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                $success = $stmt->execute([$hashed_password, $user['user_id']]);
                
                if ($success) {
                    $success = 'Đổi mật khẩu thành công!';
                    // Clear form
                    $_POST = [];
                } else {
                    $error = 'Có lỗi xảy ra khi cập nhật mật khẩu. Vui lòng thử lại.';
                }
            } else {
                $error = 'Mật khẩu hiện tại không đúng.';
            }
        } catch (PDOException $e) {
            error_log("Error changing password: " . $e->getMessage());
            $error = 'Có lỗi xảy ra: ' . $e->getMessage();
        }
    }
}

// Set page title
$page_title = 'Đổi mật khẩu';
$current_page = 'Đổi mật khẩu';
$page_subtitle = 'Thay đổi mật khẩu tài khoản của bạn';

// Include header
include __DIR__ . '/../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';
?>

<!-- Change Password Section -->
<section class="account-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <?php 
            // Pass the active page to the sidebar component
            $active_page = 'change-password';
            include __DIR__ . '/../includes/components/sidebar-account.php';
            ?>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 font-crimson fw-semibold">Đổi mật khẩu</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="changePasswordForm">
                            <div class="mb-4">
                                <label for="current_password" class="form-label">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="new_password" class="form-label">Mật khẩu mới <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">Mật khẩu phải có ít nhất 6 ký tự.</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <button type="submit" name="change_password" class="btn btn-gold">
                                    <i class="fas fa-save me-2"></i>Đổi mật khẩu
                                </button>
                                <?php require_once __DIR__ . '/../includes/config.php'; ?>
                                <a href="<?php echo SITE_URL; ?>/forgot-password" class="text-gold">Quên mật khẩu?</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    /* Password strength indicator */
    .password-strength {
        height: 5px;
        margin-top: 5px;
        border-radius: 3px;
        transition: all 0.3s ease;
    }
    
    .strength-0 { width: 20%; background-color: #dc3545; } /* Weak */
    .strength-1 { width: 40%; background-color: #fd7e14; } /* Fair */
    .strength-2 { width: 60%; background-color: #ffc107; } /* Good */
    .strength-3 { width: 80%; background-color: #20c997; } /* Strong */
    .strength-4 { width: 100%; background-color: #198754; } /* Very Strong */
    
    /* Password requirements */
    .password-requirements {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.5rem;
    }
    
    .requirement {
        display: flex;
        align-items: center;
        margin-bottom: 0.25rem;
    }
    
    .requirement i {
        margin-right: 0.5rem;
        font-size: 0.7rem;
    }
    
    .requirement.valid {
        color: #198754;
    }
    
    .requirement.valid i {
        color: #198754;
    }
    
    /* Toggle password visibility */
    .toggle-password {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
    
    .toggle-password:focus {
        box-shadow: none;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle password visibility
        const togglePasswordButtons = document.querySelectorAll('.toggle-password');
        togglePasswordButtons.forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });
        
        // Password strength checker
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthMeter = document.createElement('div');
        strengthMeter.className = 'password-strength';
        newPasswordInput.parentNode.insertBefore(strengthMeter, newPasswordInput.nextSibling);
        
        // Password requirements
        const requirements = [
            { regex: /.{8,}/, message: 'Ít nhất 8 ký tự' },
            { regex: /[A-Z]/, message: 'Ít nhất 1 chữ hoa' },
            { regex: /[a-z]/, message: 'Ít nhất 1 chữ thường' },
            { regex: /[0-9]/, message: 'Ít nhất 1 số' },
            { regex: /[^A-Za-z0-9]/, message: 'Ít nhất 1 ký tự đặc biệt' }
        ];
        
        const requirementsList = document.createElement('div');
        requirementsList.className = 'password-requirements mt-3';
        requirements.forEach((req, index) => {
            const reqElement = document.createElement('div');
            reqElement.className = 'requirement';
            reqElement.id = `req-${index}`;
            reqElement.innerHTML = `<i class="far fa-circle"></i> ${req.message}`;
            requirementsList.appendChild(reqElement);
        });
        newPasswordInput.parentNode.insertBefore(requirementsList, strengthMeter.nextSibling);
        
        function checkPasswordStrength(password) {
            let strength = 0;
            
            // Check each requirement
            requirements.forEach((req, index) => {
                const reqElement = document.getElementById(`req-${index}`);
                if (req.regex.test(password)) {
                    strength++;
                    reqElement.classList.add('valid');
                    reqElement.innerHTML = `<i class="fas fa-check-circle"></i> ${req.message}`;
                } else {
                    reqElement.classList.remove('valid');
                    reqElement.innerHTML = `<i class="far fa-circle"></i> ${req.message}`;
                }
            });
            
            // Update strength meter
            strengthMeter.className = 'password-strength';
            strengthMeter.classList.add(`strength-${strength - 1}`);
            
            return strength;
        }
        
        // Check password strength on input
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            checkPasswordStrength(password);
            
            // Check if passwords match
            if (confirmPasswordInput.value) {
                validatePasswords();
            }
        });
        
        // Validate password confirmation
        function validatePasswords() {
            const newPassword = newPasswordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (newPassword && confirmPassword) {
                if (newPassword !== confirmPassword) {
                    confirmPasswordInput.setCustomValidity('Mật khẩu không khớp');
                } else {
                    confirmPasswordInput.setCustomValidity('');
                }
            }
        }
        
        confirmPasswordInput.addEventListener('input', validatePasswords);
        
        // Update cart count when page loads
        if (typeof updateCartCount === 'function') {
            updateCartCount();
        }
    });
</script>

<?php
// Include footer
include __DIR__ . '/../includes/footer.php';
?>