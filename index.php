<?php 
// Include authentication functions
require_once __DIR__ . '/auth/auth.php';

// Include header
include __DIR__ . '/includes/header.php';

// Get database connection
$db = getConnection();

// Get featured products (4 products)
$featured_products = $db->query("
    SELECT p.*, pi.image_url,
           (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.product_id AND is_approved = TRUE) as total_reviews
    FROM products p
    LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_primary = TRUE
    WHERE p.is_active = TRUE AND p.featured = TRUE
    ORDER BY p.product_id DESC, p.created_at DESC
    LIMIT 4
");

// Get testimonials (3 testimonials)
$testimonials = $db->query("
    SELECT * FROM testimonials
    WHERE is_active = TRUE
    ORDER BY display_order, created_at DESC
    LIMIT 3
");
?>

<!-- Hero Banner Section -->
<section class="hero-section bg-light py-5">
    <div class="container">
        <div class="row align-items-center min-vh-75">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 class="display-4 font-playfair fw-bold text-dark mb-4">
                        Yến Sào Cao Cấp<br>
                        <span class="text-gold">Happy Bird's Nest</span>
                    </h1>
                    <p class="lead font-crimson text-muted mb-5">
                        Tinh hoa từ thiên nhiên, mang đến sức khỏe và sự sang trọng cho gia đình bạn.
                    </p>
                    <div class="hero-buttons">
                        <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-gold btn-lg me-3">Khám Phá Sản Phẩm</a>
                        <a href="<?php echo SITE_URL; ?>/about.php" class="btn btn-outline-gold btn-lg">Tìm Hiểu Thêm</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image text-center">
                    <img src="<?php echo ensureHttps(SITE_URL . '/demo/mockup/yensao.png'); ?>" alt="Yến Sào Cao Cấp" class="img-fluid rounded-3">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section bg-white py-5 border-top border-bottom" style="border-color: var(--light-gold) !important;">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <h3 class="stat-number font-playfair fw-bold text-gold mb-2">10+</h3>
                    <p class="stat-label font-crimson text-muted mb-0">Năm Kinh Nghiệm</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <h3 class="stat-number font-playfair fw-bold text-gold mb-2">50K+</h3>
                    <p class="stat-label font-crimson text-muted mb-0">Khách Hàng Tin Tưởng</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <h3 class="stat-number font-playfair fw-bold text-gold mb-2">100+</h3>
                    <p class="stat-label font-crimson text-muted mb-0">Sản Phẩm Chất Lượng</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <h3 class="stat-number font-playfair fw-bold text-gold mb-2">99%</h3>
                    <p class="stat-label font-crimson text-muted mb-0">Khách Hàng Hài Lòng</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="about-section section-padding">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="about-content">
                    <h2 class="section-title font-playfair">Câu Chuyện Thương Hiệu</h2>
                    <div class="gold-divider"></div>
                    <p class="section-subtitle">
                        Happy Bird's Nest được thành lập với sứ mệnh mang đến những sản phẩm yến sào cao cấp, 
                        tự nhiên và an toàn nhất cho sức khỏe của người Việt Nam.
                    </p>
                    <div class="about-features">
                        <div class="feature-item d-flex align-items-start mb-4">
                            <div class="feature-icon text-gold me-3">
                                <i class="fas fa-leaf fa-2x"></i>
                            </div>
                            <div>
                                <h5 class="font-crimson fw-semibold mb-2">100% Tự Nhiên</h5>
                                <p class="text-muted mb-0">Yến sào được khai thác từ những hang động tự nhiên, không sử dụng hóa chất.</p>
                            </div>
                        </div>
                        <div class="feature-item d-flex align-items-start mb-4">
                            <div class="feature-icon text-gold me-3">
                                <i class="fas fa-certificate fa-2x"></i>
                            </div>
                            <div>
                                <h5 class="font-crimson fw-semibold mb-2">Chứng Nhận Quốc Tế</h5>
                                <p class="text-muted mb-0">Đạt chuẩn ISO 22000, HACCP và các chứng nhận chất lượng quốc tế.</p>
                            </div>
                        </div>
                        <div class="feature-item d-flex align-items-start">
                            <div class="feature-icon text-gold me-3">
                                <i class="fas fa-shipping-fast fa-2x"></i>
                            </div>
                            <div>
                                <h5 class="font-crimson fw-semibold mb-2">Giao Hàng Toàn Quốc</h5>
                                <p class="text-muted mb-0">Hệ thống vận chuyển chuyên nghiệp, đảm bảo chất lượng sản phẩm.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-image position-relative">
                    <img src="<?php echo ensureHttps(SITE_URL . '/demo/mockup/yensao.png'); ?>" alt="Về Happy Bird's Nest" class="img-fluid rounded-3 shadow-lg">
                    <div class="about-badge position-absolute" style="bottom: 30px; left: 30px;">
                        <div class="badge-content bg-white p-4 rounded-3 shadow text-center">
                            <h4 class="text-gold font-playfair fw-bold mb-1">10+</h4>
                            <p class="mb-0 small">Năm Kinh Nghiệm</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section id="products" class="products-section section-padding bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Sản Phẩm Nổi Bật</h2>
                <div class="gold-divider"></div>
                <p class="section-subtitle">Khám phá bộ sưu tập yến sào cao cấp được yêu thích nhất</p>
            </div>
        </div>
        <div class="row g-4">
            <?php foreach ($featured_products as $product): ?>
            <div class="col-lg-3 col-md-6">
                <div class="product-card luxury-card h-100">
                    <div class="product-image position-relative">
                        <img src="<?php echo htmlspecialchars(ensureHttps($product['image_url'] ?? SITE_URL . '/demo/mockup/yensao.png')); ?>" 
                             alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="img-fluid">
                        <?php if (!empty($product['badge'])): ?>
                        <div class="product-badge position-absolute top-0 start-0 m-3">
                            <span class="badge bg-gold"><?php echo htmlspecialchars($product['badge']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="product-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.5); opacity: 0; transition: all 0.3s;">
                            <div class="overlay-buttons">
                                <a href="products.php?id=<?php echo $product['product_id']; ?>" class="btn btn-white btn-sm me-2">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="#" class="btn btn-gold btn-sm">
                                    <i class="fas fa-shopping-cart"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="product-info p-4">
                        <div class="product-rating mb-2">
                            <?php 
                            $rating = floor($product['rating_average']);
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <i class="fas fa-star <?php echo $i <= $rating ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                            <span class="text-muted ms-2">(<?php echo number_format($product['review_count']); ?> đánh giá)</span>
                        </div>
                        <h5 class="product-name font-crimson fw-semibold mb-3">
                            <a href="products.php?id=<?php echo $product['product_id']; ?>" class="text-dark text-decoration-none">
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </a>
                        </h5>
                        <div class="product-price">
                            <span class="current-price text-gold fw-bold fs-5"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                            <?php if ($product['original_price'] > $product['price']): ?>
                            <span class="original-price text-muted text-decoration-line-through ms-2"><?php echo number_format($product['original_price'], 0, ',', '.'); ?>đ</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="row mt-5">
            <div class="col-12 text-center">
                <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-outline-gold btn-lg">Xem Tất Cả Sản Phẩm</a>
            </div>
        </div>
    </div>
</section>

<style>
    .product-card:hover .product-overlay {
        opacity: 1 !important;
    }
    
    .btn-white {
        background: white;
        color: var(--text-dark);
    }
    
    .btn-white:hover {
        background: var(--soft-gray);
        color: var(--text-dark);
    }
</style>

<!-- Process Section -->
<section class="process-section section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Quy Trình Sản Xuất</h2>
                <div class="gold-divider"></div>
                <p class="section-subtitle">Từ khai thác đến chế biến, chúng tôi tuân thủ quy trình nghiêm ngặt</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="process-step text-center">
                    <div class="step-icon text-gold mb-4">
                        <i class="fas fa-mountain fa-3x"></i>
                    </div>
                    <h5 class="font-crimson fw-semibold mb-3">Khai Thác Tự Nhiên</h5>
                    <p class="text-muted">Thu hoạch yến sào từ những hang động tự nhiên, đảm bảo chất lượng nguyên bản.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="process-step text-center">
                    <div class="step-icon text-gold mb-4">
                        <i class="fas fa-hand-sparkles fa-3x"></i>
                    </div>
                    <h5 class="font-crimson fw-semibold mb-3">Làm Sạch Thủ Công</h5>
                    <p class="text-muted">Quy trình làm sạch hoàn toàn bằng tay, loại bỏ tạp chất mà vẫn giữ nguyên dinh dưỡng.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="process-step text-center">
                    <div class="step-icon text-gold mb-4">
                        <i class="fas fa-flask fa-3x"></i>
                    </div>
                    <h5 class="font-crimson fw-semibold mb-3">Kiểm Tra Chất Lượng</h5>
                    <p class="text-muted">Kiểm nghiệm nghiêm ngặt tại phòng lab hiện đại, đảm bảo an toàn tuyệt đối.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="process-step text-center">
                    <div class="step-icon text-gold mb-4">
                        <i class="fas fa-box fa-3x"></i>
                    </div>
                    <h5 class="font-crimson fw-semibold mb-3">Đóng Gói Cao Cấp</h5>
                    <p class="text-muted">Bao bì sang trọng, bảo quản trong điều kiện lý tưởng để giữ nguyên chất lượng.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section section-padding bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Khách Hàng Nói Gì</h2>
                <div class="gold-divider"></div>
                <p class="section-subtitle">Những chia sẻ chân thật từ khách hàng đã tin tưởng sử dụng</p>
            </div>
        </div>
        <div class="row g-4">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="col-lg-4 col-md-6">
                <div class="testimonial-card luxury-card h-100 p-4">
                    <div class="testimonial-content mb-4">
                        <div class="quote-icon text-gold mb-3">
                            <i class="fas fa-quote-left fa-2x"></i>
                        </div>
                        <p class="testimonial-text mb-0"><?php echo htmlspecialchars($testimonial['testimonial_text']); ?></p>
                    </div>
                    <div class="testimonial-author d-flex align-items-center">
                        <img src="<?php echo htmlspecialchars(ensureHttps($testimonial['customer_avatar'] ?? SITE_URL . '/demo/mockup/yensao.png')); ?>" 
                             alt="<?php echo htmlspecialchars($testimonial['customer_name']); ?>" 
                             class="author-avatar rounded-circle me-3" width="60" height="60">
                        <div>
                            <h6 class="author-name font-crimson fw-semibold mb-1"><?php echo htmlspecialchars($testimonial['customer_name']); ?></h6>
                            <?php if (!empty($testimonial['customer_position'])): ?>
                            <p class="author-position text-muted mb-2"><?php echo htmlspecialchars($testimonial['customer_position']); ?></p>
                            <?php endif; ?>
                            <div class="author-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'text-warning' : 'text-muted'; ?> small"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Index page loaded, checking updateCartCount function...');
    console.log('updateCartCount function exists:', typeof updateCartCount === 'function');
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    } else {
        console.log('updateCartCount function not found!');
    }
});
</script>

<?php include 'includes/footer.php'; ?>
