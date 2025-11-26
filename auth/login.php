<?php
// Include authentication functions
require_once __DIR__ . '/auth.php';

// Get database connection
$pdo = getConnection();

// Set page title
$page_title = 'Đăng Nhập';
$current_page = 'Đăng Nhập';
$page_subtitle = 'Đăng nhập vào tài khoản của bạn';

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $errors = [];

    // Basic validation - Allow both email and username
    if (empty($email)) {
        $errors[] = 'Vui lòng nhập email hoặc tên đăng nhập';
    }

    if (empty($password)) {
        $errors[] = 'Vui lòng nhập mật khẩu';
    }

    if (empty($errors)) {
        // Check in users table - support both email and username login
        // Check both email and username columns
        $sql = "SELECT user_id, username, email, first_name, last_name, password_hash, is_active, 
                COALESCE(role, 'user') as role 
                FROM users 
                WHERE email = ? OR username = ?";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // If username or role column doesn't exist, try without them
            error_log("Login query error: " . $e->getMessage());
            $sql = "SELECT user_id, email, first_name, last_name, password_hash, is_active 
                    FROM users WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $user['username'] = $user['email']; // Use email as username
                $user['role'] = 'user'; // Default role
            }
        }
        
        if ($user) {
            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Check if account is active
                if (!$user['is_active']) {
                    $errors[] = 'Tài khoản của bạn đã bị vô hiệu hóa. Vui lòng liên hệ quản trị viên.';
                } else {
                    $user_role = $user['role'] ?? 'user';
                    $is_admin = in_array(strtolower($user_role), ['admin', 'super_admin', 'editor']);
                    
                    if ($is_admin) {
                        // Set admin session variables
                        $_SESSION['admin_id'] = $user['user_id'];
                        $_SESSION['admin_username'] = $user['username'] ?? $user['email'];
                        $_SESSION['admin_email'] = $user['email'];
                        $_SESSION['admin_role'] = $user_role;
                        $_SESSION['admin_full_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                        $_SESSION['is_admin'] = true;
                        
                        // Also set user session for compatibility
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'] ?? $user['email'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['first_name'] = $user['first_name'] ?? '';
                        $_SESSION['last_name'] = $user['last_name'] ?? '';
                    } else {
                        // Set regular user session variables
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['username'] = $user['username'] ?? $user['email'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['first_name'] = $user['first_name'] ?? '';
                        $_SESSION['last_name'] = $user['last_name'] ?? '';
                        $_SESSION['role'] = $user_role;
                        $_SESSION['is_admin'] = false;
                    
                        // Set remember me cookie if checked
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expires = time() + (86400 * 30); // 30 days
                            setcookie('remember_token', $token, $expires, '/');
                            
                            // Store token in database (you'll need to add a remember_tokens table)
                            try {
                                $sql = "INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)";
                                $expires_date = date('Y-m-d H:i:s', $expires);
                                $pdo->prepare($sql)->execute([$user['user_id'], $token, $expires_date]);
                            } catch (PDOException $e) {
                                // Table doesn't exist, skip
                                error_log("Remember tokens table not found");
                            }
                        }
                    }
                    
                    // Update last login time
                    $updateSql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
                    $pdo->prepare($updateSql)->execute([$user['user_id']]);
                    
                    // Redirect based on role
                    if ($is_admin) {
                        // Admin always goes to dashboard, unless redirect_url is set
                        $redirect_url = $_SESSION['redirect_url'] ?? SITE_URL . '/admin/index.php';
                        unset($_SESSION['redirect_url']);
                        header("Location: $redirect_url");
                        exit();
                    } else {
                        // Regular users go to homepage or intended page
                        $redirect_url = $_SESSION['redirect_url'] ?? SITE_URL . '/';
                        unset($_SESSION['redirect_url']);
                        header("Location: $redirect_url");
                        exit();
                    }
                }
            } else {
                // Generic error message for security
                $errors[] = 'Email hoặc mật khẩu không chính xác';
            }
        } else {
            $errors[] = 'Email hoặc mật khẩu không chính xác';
        }
    }
}

// Include header
include '../includes/header.php';

// Include page header component
include '../includes/components/page-header.php';

// Display errors if any
if (!empty($errors)) {
    echo '<div class="container mt-4">';
    foreach ($errors as $error) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($error) . '</div>';
    }
    echo '</div>';
}
?>

<!-- Login Section -->
<section class="auth-section" style="padding: 100px 0;">
    <div class="container" style="margin-top: -50px;">
        <div class="row justify-content-center align-items-center" style="min-height: 60vh;">
            <div class="col-lg-5">
                <div class="auth-card luxury-card p-4 p-lg-5">
                    <div class="text-center mb-5">
                        <h2 class="font-playfair fw-bold mb-3">Đăng Nhập</h2>
                        <div class="gold-divider mx-auto mb-4"></div>
                        <p class="text-muted">Vui lòng đăng nhập để tiếp tục</p>
                    </div>

                    <form action="" method="POST" class="auth-form">
                        <div class="mb-4">
                            <label for="email" class="form-label">Email / Username <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-gold text-white"><i class="fas fa-envelope"></i></span>
                                <input type="text" class="form-control" id="email" name="email" required 
                                       placeholder="Nhập email hoặc tên đăng nhập">
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                                <?php require_once __DIR__ . '/../includes/config.php'; ?>
                                <a href="<?php echo SITE_URL; ?>/forgot-password" class="text-gold small">Quên mật khẩu?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-gold text-white"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" required 
                                       placeholder="Nhập mật khẩu của bạn">
                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label" for="remember">
                                Ghi nhớ đăng nhập
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gold btn-lg">Đăng Nhập</button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <p class="mb-0">Chưa có tài khoản? 
                            <a href="<?php echo SITE_URL; ?>/register" class="text-gold fw-semibold">Đăng ký ngay</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    /* Auth Section Styles */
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

    .toggle-password {
        border-left: none;
        background-color: #f8f9fa;
        border: 1px solid #e0e0e0;
        border-left: none;
    }

    .divider {
        position: relative;
        text-align: center;
        margin: 20px 0;
    }

    .divider:before {
        content: "";
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        height: 1px;
        background-color: #e0e0e0;
        z-index: -1;
    }

    .divider span {
        position: relative;
        padding: 0 15px;
        background-color: white;
    }

    .social-login .btn {
        padding: 10px 20px;
        border-radius: 30px;
        font-weight: 500;
        transition: all 0.3s;
    }

    .social-login .btn:hover {
        transform: translateY(-2px);
    }
</style>

<script>
    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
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
