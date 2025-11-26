<?php
// Include config for SITE_URL
require_once __DIR__ . '/../includes/config.php';

// Include authentication functions
require_once __DIR__ . '/auth.php';

// Get database connection
$pdo = getConnection();

// Set page title
$page_title = 'Đăng Ký';
$current_page = 'Đăng Ký';
$page_subtitle = 'Tạo tài khoản mới';

// Process registration form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate form data
    if (empty($first_name)) {
        $errors[] = 'Vui lòng nhập họ của bạn';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Vui lòng nhập tên của bạn';
    }
    
    if (empty($email)) {
        $errors[] = 'Vui lòng nhập địa chỉ email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Địa chỉ email không hợp lệ';
    }
    
    if (empty($phone)) {
        $errors[] = 'Vui lòng nhập số điện thoại';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $errors[] = 'Số điện thoại không hợp lệ';
    }
    
    if (strlen($password) < 8) {
        $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $checkEmail = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $checkEmail->execute([$email]);
        
        if ($checkEmail->rowCount() > 0) {
            $errors[] = 'Email này đã được đăng ký. Vui lòng sử dụng email khác.';
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Generate username from email
            $username = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $first_name . $last_name . substr($email, 0, strpos($email, '@'))));
            
            // Ensure username is unique
            $base_username = $username;
            $counter = 1;
            while (true) {
                $checkUsername = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
                $checkUsername->execute([$username]);
                if ($checkUsername->rowCount() === 0) {
                    break;
                }
                $username = $base_username . $counter++;
            }
            
            // Hash the password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Prepare SQL statement
            $sql = "INSERT INTO users (username, first_name, last_name, email, phone, password_hash, role, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 'user', NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $first_name, $last_name, $email, $phone, $password_hash]);
            
            // Get the new user ID
            $user_id = $pdo->lastInsertId();
            
            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = 'user';
            
            // Set success message
            $_SESSION['success_message'] = 'Đăng ký tài khoản thành công!';
            
            // Redirect to home page
            header('Location: ' . SITE_URL);
            exit();
            
        } catch (PDOException $e) {
            $errors[] = 'Đã xảy ra lỗi khi đăng ký. Vui lòng thử lại sau.';
            // For debugging:
            // $errors[] = $e->getMessage();
        }
    }
}

// Include header
include '../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Display success message if redirected from successful registration
if (isset($_SESSION['success_message'])) {
    echo '<div class="container mt-4">
            <div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>
          </div>';
    unset($_SESSION['success_message']);
}

// Display errors if any
if (!empty($errors)) {
    echo '<div class="container mt-4">';
    foreach ($errors as $error) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($error) . '</div>';
    }
    echo '</div>';
}
?>

<!-- Register Section -->
<section class="auth-section" style="padding: 100px 0;">
    <div class="container" style="margin-top: -50px;">
        <div class="row justify-content-center align-items-center" style="min-height: 60vh;">
            <div class="col-lg-8">
                <div class="auth-card luxury-card p-4 p-lg-5">
                    <div class="text-center mb-5">
                        <h2 class="font-playfair fw-bold mb-3">Tạo Tài Khoản</h2>
                        <div class="gold-divider mx-auto mb-4"></div>
                        <p class="text-muted">Điền thông tin để đăng ký tài khoản mới</p>
                    </div>

                    <form action="" method="POST" class="auth-form" id="registerForm" onsubmit="return validateForm()">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="first_name" class="form-label">Họ <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-gold text-white"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="first_name" name="first_name" required 
                                           placeholder="Nhập họ của bạn">
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="last_name" class="form-label">Tên <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-gold text-white"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="last_name" name="last_name" required 
                                           placeholder="Nhập tên của bạn">
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-gold text-white"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       placeholder="Nhập địa chỉ email của bạn">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="phone" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-gold text-white"><i class="fas fa-phone"></i></span>
                                <input type="tel" class="form-control" id="phone" name="phone" required 
                                       placeholder="Nhập số điện thoại của bạn">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="password" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-gold text-white"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required 
                                           placeholder="Tạo mật khẩu">
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">Mật khẩu phải có ít nhất 8 ký tự</div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="confirm_password" class="form-label">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-gold text-white"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                           placeholder="Nhập lại mật khẩu">
                                    <button class="btn btn-outline-secondary toggle-confirm-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                Tôi đồng ý với <a href="#" class="text-gold">Điều khoản dịch vụ</a> và <a href="#" class="text-gold">Chính sách bảo mật</a> <span class="text-danger">*</span>
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gold btn-lg">Đăng Ký</button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <p class="mb-0">Đã có tài khoản? 
                            <?php require_once __DIR__ . '/../includes/config.php'; ?>
                            <a href="<?php echo SITE_URL; ?>/login" class="text-gold fw-semibold">Đăng nhập ngay</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    /* Reuse the same styles from login.php */
    .auth-card {
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .auth-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    .auth-form .form-control {
        padding: 12px 15px;
        border: 1px solid #e0e0e0;
        transition: all 0.3s;
    }

    .auth-form .form-control:focus {
        border-color: var(--primary-gold);
        box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
    }

    .input-group-text {
        background-color: #f8f9fa;
        border: 1px solid #e0e0e0;
        border-right: none;
    }

    .toggle-password, .toggle-confirm-password {
        border-left: none;
        background-color: #f8f9fa;
        border: 1px solid #e0e0e0;
        border-left: none;
    }

    .form-text {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }
</style>

<script>
    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle main password
        const togglePassword = document.querySelector('.toggle-password');
        const password = document.querySelector('#password');
        
        if (togglePassword) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        }

        // Toggle confirm password
        const toggleConfirmPassword = document.querySelector('.toggle-confirm-password');
        const confirmPassword = document.querySelector('#confirm_password');
        
        if (toggleConfirmPassword) {
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        }

        // Form validation
        function validateForm() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const terms = document.getElementById('terms');
            
            if (password.value !== confirmPassword.value) {
                alert('Mật khẩu xác nhận không khớp!');
                confirmPassword.focus();
                return false;
            }
            
            if (password.value.length < 8) {
                alert('Mật khẩu phải có ít nhất 8 ký tự!');
                password.focus();
                return false;
            }
            
            if (!terms.checked) {
                alert('Vui lòng đồng ý với Điều khoản dịch vụ và Chính sách bảo mật!');
                return false;
            }
            
            return true;
        }
        
        // Update cart count when page loads
        if (typeof updateCartCount === 'function') {
            updateCartCount();
        }
    });
</script>

<?php
// Include footer
include '../includes/footer.php';
?>
