<?php
// Include configuration
require_once __DIR__ . '/config.php';

// Set page title
$page_title = isset($page_title) ? $page_title : 'Trang Chủ';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="mTU4TPgg3nzGPioOOj3tqxl3lwIluG9r9nwGRk3o">
    <?php
    // Force HTTPS upgrade for production domain
    $is_production_meta = isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'happybirdnest.com') !== false;
    if ($is_production_meta): ?>
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <?php endif; ?>

    <title><?php echo htmlspecialchars($page_title . ' - ' . SITE_NAME); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(SITE_NAME . ' - ' . SITE_TAGLINE); ?>">
    <meta name="keywords" content="yến sào, yến sào cao cấp, <?php echo SITE_NAME; ?>, yến sào tự nhiên, yến sào Việt Nam">

    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo IMAGES_URL; ?>/logo.png" type="image/png">
    
    <!-- Google Fonts - Chỉ load 2 font cần thiết -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700;1,800;1,900&family=Crimson+Text:ital,wght@0,400;0,600;0,700;1,400;1,600;1,700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Animate CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">

    <!-- Elfsight Website Translator -->
    <script src="https://elfsightcdn.com/platform.js" async></script>

    <!-- Custom CSS -->
    <style>
        /* Đặt font mặc định cho body */
        body {
            font-family: <?php echo FONT_BODY; ?>;
            color: <?php echo COLOR_TEXT_DARK; ?>;
            line-height: <?php echo LINE_HEIGHT_BASE; ?>;
            font-size: <?php echo FONT_SIZE_BASE; ?>;
            font-weight: <?php echo FONT_WEIGHT_REGULAR; ?>;
        }

        /* Áp dụng font chữ cho các phần tử văn bản thông thường */
        p, a, span, div, input, textarea, select, button, label, li, td, th, small, em, strong, b,
        .btn, .form-control, .dropdown-menu, .nav-link, .navbar-nav,
        .card-text, .text-muted, .product-name, .product-price,
        .footer, .footer a, .footer p, .footer span, .footer li {
            font-family: inherit;
            color: inherit;
            line-height: inherit;
            font-size: inherit;
            font-weight: inherit;
        }
        
        /* Icon fonts: giữ nguyên thiết lập mặc định từ thư viện */
        .bi, [class^="bi-"], [class*=" bi-"] {
            font-family: 'bootstrap-icons';
        }

        /* Chỉ sử dụng Playfair Display cho các tiêu đề lớn và văn bản thay thế logo */
        h1,
        .display-1, .display-2,
        .navbar-brand,
        .hero-title,
        .hero-content h1,
        .section-title,
        .page-title {
            font-family: <?php echo FONT_HEADINGS; ?> !important;
            font-weight: <?php echo FONT_WEIGHT_BOLD; ?>;
            line-height: <?php echo LINE_HEIGHT_HEADING; ?>;
            color: <?php echo COLOR_TEXT_DARK; ?>;
        }

        /* Các tiêu đề nhỏ và văn bản còn lại sử dụng Crimson Text */
        h2, h3, h4, h5, h6,
        .card-title, .modal-title,
        .section-heading, .widget-title,
        .display-3, .display-4, .display-5, .display-6 {
            font-family: <?php echo FONT_BODY; ?>;
            font-weight: <?php echo FONT_WEIGHT_SEMIBOLD; ?>;
            color: <?php echo COLOR_TEXT_DARK; ?>;
        }

        /* Đảm bảo logo luôn sử dụng Playfair Display */
        .navbar-brand {
            font-family: <?php echo FONT_HEADINGS; ?> !important;
            font-weight: <?php echo FONT_WEIGHT_BOLD; ?>;
        }

        /* Adjust heading sizes */
        h1, .display-3 { font-size: 2.5rem; }
        h2 { font-size: 2rem; }
        h3 { font-size: 1.75rem; }
        h4 { font-size: 1.5rem; }
        h5 { font-size: 1.25rem; }
        h6 { font-size: 1.1rem; }

        /* Links */
        a {
            color: <?php echo COLOR_PRIMARY; ?>;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: var(--dark-gold);
        }

        /* Buttons */
        .btn {
            font-family: <?php echo FONT_BUTTONS; ?>;
            font-weight: <?php echo FONT_WEIGHT_SEMIBOLD; ?>;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 0.6rem 1.5rem;
            border-radius: 0;
            transition: all 0.3s ease;
        }

        /* Navigation */
        .navbar-nav .nav-link {
            font-family: <?php echo FONT_NAVIGATION; ?>;
            font-weight: <?php echo FONT_WEIGHT_SEMIBOLD; ?>;
            font-size: <?php echo FONT_SIZE_BASE; ?>;
            padding: 0.5rem 1rem;
            position: relative;
        }

        /* Product Cards */
        .product-name {
            font-family: <?php echo FONT_BODY; ?>;
            font-weight: <?php echo FONT_WEIGHT_SEMIBOLD; ?>;
            font-size: <?php echo FONT_SIZE_LARGE; ?>;
        }

        .product-price {
            font-family: <?php echo FONT_BODY; ?>;
        }

        .current-price {
            font-size: <?php echo FONT_SIZE_LARGE; ?>;
            font-weight: <?php echo FONT_WEIGHT_BOLD; ?>;
        }

        .original-price {
            font-size: <?php echo FONT_SIZE_SMALL; ?>;
        }

        /* Form Elements */
        input, textarea, select, button {
            font-family: <?php echo FONT_BODY; ?>;
        }

        :root {
            --primary-gold: #F2D98D;
            --secondary-gold: #F8E6A0;
            --light-gold: #FDF2C7;
            --dark-gold: #E6C068;
            --accent-gold: #FAE5B4;
            --pure-white: #FFFFFF;
            --cream-white: #FEFEFE;
            --soft-gray: #F8F9FA;
            --text-dark: #2C3E50;
            --text-light: #6C757D;
            --metallic-gold: linear-gradient(135deg, #F2D98D 0%, #F8E6A0 50%, #E6C068 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Crimson Text', serif;
            line-height: 1.6;
            color: var(--text-dark);
            background-color: var(--pure-white);
            overflow-x: hidden;
        }

        .font-playfair {
            font-family: 'Playfair Display', serif;
        }

        .font-crimson {
            font-family: 'Crimson Text', serif;
        }

        /* Typography Hierarchy */
        h1,
        .section-title,
        .hero-content h1 {
            font-family: 'Playfair Display', serif;
        }

        h2, h3, h4, h5, h6,
        .product-name, .testimonial-card h6, .footer-widget h5,
        p, span, a, .btn, .nav-link, .dropdown-item, .text-content {
            font-family: 'Crimson Text', serif;
        }

        .text-gold {
            color: var(--primary-gold);
        }

        .bg-gold {
            background-color: var(--primary-gold);
        }

        .bg-gradient-gold {
            background: var(--metallic-gold);
        }

        .btn-gold {
            background: var(--metallic-gold);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 30px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
            color: white;
        }

        .btn-outline-gold {
            border: 2px solid var(--primary-gold);
            color: var(--primary-gold);
            background: transparent;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 30px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-outline-gold:hover {
            background: var(--metallic-gold);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
        }

        .section-padding {
            padding: 80px 0;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
            position: relative;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: var(--text-light);
            margin-bottom: 3rem;
        }

        .luxury-card {
            background: var(--pure-white);
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .luxury-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .gold-divider {
            width: 80px;
            height: 3px;
            background: var(--metallic-gold);
            margin: 20px auto;
            border-radius: 2px;
        }

        .main-content {
            margin-top: 80px;
        }

        .min-vh-75 {
            min-height: 75vh;
        }

        /* Preloader */
        #preloader {
            position: fixed;
            left: 0;
            top: 0;
            z-index: 9999999;
            width: 100%;
            height: 100%;
            background: var(--pure-white);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--light-gold);
            border-top: 3px solid var(--primary-gold);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-top: 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .section-title {
                font-size: 2rem;
            }
            
            .main-content {
                margin-top: 100px;
            }
            
            .section-padding {
                padding: 60px 0;
            }
        }
    </style>

    <style>
    .hero-content h1 {
        font-size: 3.5rem;
        line-height: 1.2;
    }

    .product-card {
        transition: all 0.3s ease;
        border: none;
    }

    .product-card:hover {
        transform: translateY(-5px);
    }

    .product-image {
        overflow: hidden;
        border-radius: 15px 15px 0 0;
        height: 250px;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .testimonial-card {
        border-left: 4px solid var(--primary-gold);
    }

    .author-avatar {
        width: 60px;
        height: 60px;
        object-fit: cover;
    }

    @media (max-width: 768px) {
        .hero-content h1 {
            font-size: 2.5rem;
        }
        
        .hero-buttons .btn {
            display: block;
            margin-bottom: 15px;
        }
    }
</style>
<style>
    @media (max-width: 991px) {
    /* Mobile layout: center site title/logo, keep hamburger left and above widget */
    .navbar {
        position: relative;
    }
    .navbar .navbar-toggler {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        z-index: 1300;
    }
    .navbar .navbar-brand {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        z-index: 1299;
        margin: 0;
        padding-left: 0;
        padding-right: 0;
    }
    /* Keep collapse/content below header when opened */
    /* Make mobile menu overlay instead of pushing content */
    .navbar .collapse {
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: white;
        z-index: 1280;
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        padding: 0.5rem 0;
    }
    /* Ensure widget stays behind toggler but remains fixed */
    .elfsight-app-f9af880a-e733-4788-a640-f6c79d04da35 {
        z-index: 1200;
    }
}

/* ===== Fix overflow ngang trên mobile =====
   Thêm các quy tắc bảo hộ để ngăn phần tử nào đó ép rộng vượt viewport,
   đặc biệt là widget/iframe hoặc phần tử absolute/fixed. */
/* Ngăn tràn ngang toàn cục */
html, body {
    max-width: 100%;
    overflow-x: hidden;
}

/* Hạn chế widget/tài nguyên nhúng vượt quá viewport */
.elfsight-app-f9af880a-e733-4788-a640-f6c79d04da35,
.elfsight-app-f9af880a-e733-4788-a640-f6c79d04da35 iframe,
iframe {
    max-width: 100%;
    box-sizing: border-box;
}

/* Đảm bảo các phần tử absolute/fixed giữ trong viewport */
.navbar .collapse,
.position-fixed,
.position-absolute {
    box-sizing: border-box;
    max-width: 100%;
    left: 0;
    right: 0;
}
</style>
</head>
<body>
    <!-- Preloader -->
    <div id="preloader">
        <div class="font-playfair fw-bold text-gold" style="font-size: 24px; margin-bottom: 20px;">
            <?php echo SITE_NAME; ?>
        </div>
        <div class="loading-spinner"></div>
    </div>

    <!-- Header -->
    <header class="sticky-top">
    <nav class="navbar navbar-expand-lg bg-white py-3">
        <div class="container">
            <!-- Logo -->
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <span class="font-playfair fw-bold text-gold fs-3"><?php echo SITE_NAME; ?></span>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <?php
            // Get current page filename
            $current_page_file = basename($_SERVER['PHP_SELF']);
            $home_page = basename(SITE_URL);
            
            // Function to check if current page matches nav item
            function isActive($page, $current, $home = false) {
                if ($home) {
                    return ($current === $page || $current === $home) ? 'active' : '';
                }
                return ($current === $page) ? 'active' : '';
            }
            ?>
            
            <!-- Navigation -->
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link font-crimson px-4 <?php echo isActive('index.php', $current_page_file, $home_page) ? 'text-gold fw-semibold' : 'text-dark'; ?>" 
                           href="<?php echo SITE_URL; ?>">Trang Chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-crimson px-4 <?php echo isActive('products.php', $current_page_file) ? 'text-gold fw-semibold' : 'text-dark'; ?>" 
                           href="<?php echo SITE_URL; ?>/products">Sản Phẩm</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-crimson px-4 <?php echo isActive('about.php', $current_page_file) ? 'text-gold fw-semibold' : 'text-dark'; ?>" 
                           href="<?php echo SITE_URL; ?>/about">Giới Thiệu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-crimson px-4 <?php echo isActive('news.php', $current_page_file) ? 'text-gold fw-semibold' : 'text-dark'; ?>" 
                           href="<?php echo SITE_URL; ?>/news">Tin Tức</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-crimson px-4 <?php echo isActive('contact.php', $current_page_file) ? 'text-gold fw-semibold' : 'text-dark'; ?>" 
                           href="<?php echo SITE_URL; ?>/contact">Liên Hệ</a>
                    </li>
                </ul>
                
                <!-- Right Side -->
                <div class="d-flex align-items-center">
                    <!-- Cart -->
                    <a href="<?php echo SITE_URL; ?>/cart" class="text-dark me-3 position-relative" title="Giỏ hàng">
                        <i class="fas fa-shopping-cart fs-4"></i>
                        <span class="cart-count badge bg-gold text-dark position-absolute top-0 start-100 translate-middle rounded-pill d-none" style="font-size: 0.7rem; min-width: 18px; height: 18px; line-height: 18px;">0</span>
                    </a>
                    
                    <!-- Account -->
                    <?php
                    // Check if user is admin
                    if (!function_exists('isAdmin')) {
                        require_once __DIR__ . '/../auth/auth.php';
                    }
                    $is_admin = isAdmin();
                    
                    if ($is_admin):
                    ?>
                        <!-- Admin Dropdown -->
                        <div class="dropdown me-3">
                            <a href="#" class="text-dark dropdown-toggle" id="adminAccountDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Tài khoản Admin">
                                <i class="fas fa-user-circle fs-4"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminAccountDropdown">
                                <li>
                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>/account">
                                        <i class="fas fa-user me-2"></i>Tài khoản (User)
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>/admin/index.php">
                                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard (Admin)
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <!-- Regular User Account -->
                        <a href="<?php echo SITE_URL; ?>/account" class="text-dark me-3" title="Tài khoản">
                            <i class="fas fa-user-circle fs-4"></i>
                        </a>
                    <?php endif; ?>
                    <span class="text-muted">|</span>
                    <span class="ms-3 font-crimson text-muted">Hotline: <?php echo CONTACT_PHONE; ?></span>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Elfsight Website Translator Widget -->
    <div class="elfsight-app-f9af880a-e733-4788-a640-f6c79d04da35" data-elfsight-app-lazy></div>
</header>

<script>
// Simple cart count loader
function loadCartCount() {
    <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
    // Try different API paths
    const apiPaths = [
        'api/get-cart-count.php',
        '../api/get-cart-count.php',
        '/Happy_BirdNest/api/get-cart-count.php'
    ];
    
    let currentPath = 0;
    
    function tryNextPath() {
        if (currentPath >= apiPaths.length) {
            console.log('All API paths failed');
            return;
        }
        
        const path = apiPaths[currentPath];
        console.log('Trying API path:', path);
        
        fetch(path, {
            method: 'GET',
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Cart count response:', data);
            if (data.success) {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    if (data.cart_quantity > 0) {
                        cartCount.textContent = data.cart_quantity;
                        cartCount.classList.remove('d-none');
                        console.log('Cart count updated to:', data.cart_quantity);
                    } else {
                        cartCount.classList.add('d-none');
                        console.log('Cart count hidden (0 items)');
                    }
                } else {
                    console.log('Cart count element not found!');
                }
            }
        })
        .catch(error => {
            console.log('API path failed:', path, error);
            currentPath++;
            tryNextPath();
        });
    }
    
    tryNextPath();
    <?php else: ?>
    console.log('User not logged in, hiding cart count');
    const cartCount = document.querySelector('.cart-count');
    if (cartCount) {
        cartCount.classList.add('d-none');
    }
    <?php endif; ?>
}

// Load cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Header script loaded');
    loadCartCount();
});

// Function to update cart count globally
function updateCartCount() {
    loadCartCount();
}
</script>


<style>
    .navbar-toggler {
        border: none !important;
    }

    .navbar-toggler:focus {
        box-shadow: none;
    }

    .navbar-toggler-icon {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%23F2D98D' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }

    .nav-link {
        transition: color 0.3s ease;
    }

    .nav-link:hover {
        color: var(--primary-gold) !important;
    }

    @media (max-width: 991px) {
        .navbar-nav {
            text-align: center;
            padding-top: 20px;
        }
    }
</style>

    <!-- Main Content -->
    <main class="main-content">
