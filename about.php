<?php
// Include authentication functions
require_once __DIR__ . '/auth/auth.php';

// Set page title
$page_title = 'Giới Thiệu';
$current_page = 'Giới Thiệu';
$page_subtitle = 'Tìm hiểu thêm về Happy BirdNest và các sản phẩm yến sào cao cấp';

// Get database connection
$db = getConnection();

// Include header
include __DIR__ . '/includes/header.php';

// Get team members from database
$team_members = $db->query("
    SELECT * FROM team_members
    WHERE is_active = TRUE
    ORDER BY display_order, member_id
");

// Include page header component
include 'includes/components/page-header.php';
?>

<!-- About Section -->
<section class="about-section section-padding">
    <div class="container">
        <div class="row align-items-center g-5 mb-5">
            <div class="col-lg-6">
                <div class="about-image position-relative">
                    <img src="demo/mockup/yensao.png" alt="Về Happy Bird's Nest" class="img-fluid rounded-3 shadow">
                    <div class="experience-badge bg-gold text-white p-3 rounded-circle position-absolute bottom-0 start-0 m-4">
                        <h4 class="mb-0 font-playbold">10+</h4>
                        <p class="mb-0 small">Năm Kinh Nghiệm</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="section-title mb-4">
                    <span class="text-gold fw-bold">Giới Thiệu</span>
                    <h2 class="font-playfair fw-bold mb-3">Chào Mừng Đến Với Happy Bird's Nest</h2>
                    <div class="gold-divider mb-4"></div>
                </div>
                <p class="lead">
                    Tự hào là thương hiệu yến sào cao cấp hàng đầu Việt Nam, Happy Bird's Nest mang đến những sản phẩm yến sào nguyên chất 100%, đảm bảo chất lượng và an toàn cho sức khỏe người tiêu dùng.
                </p>
                <p>
                    Với hơn 10 năm kinh nghiệm trong lĩnh vực khai thác và chế biến yến sào, chúng tôi cam kết mang đến những sản phẩm chất lượng cao, đạt tiêu chuẩn vệ sinh an toàn thực phẩm, góp phần nâng cao sức khỏe cộng đồng.
                </p>
                <div class="signature mt-4">
                    <p class="mb-0">Trân trọng,</p>
                    <h5 class="font-playfair fw-bold text-gold mb-0">Đội ngũ Happy Bird's Nest</h5>
                </div>
            </div>
        </div>

        <!-- Mission & Vision -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon bg-soft-gold text-gold mb-4">
                            <i class="fas fa-bullseye fa-2x"></i>
                        </div>
                        <h3 class="h4 font-playfair fw-bold mb-3">Sứ Mệnh</h3>
                        <p class="mb-0">
                            Mang đến nguồn dinh dưỡng vàng từ thiên nhiên, góp phần nâng cao sức khỏe và chất lượng cuộc sống cho mọi gia đình Việt Nam.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon bg-soft-gold text-gold mb-4">
                            <i class="fas fa-eye fa-2x"></i>
                        </div>
                        <h3 class="h4 font-playfair fw-bold mb-3">Tầm Nhìn</h3>
                        <p class="mb-0">
                            Trở thành thương hiệu yến sào uy tín hàng đầu Việt Nam, vươn tầm quốc tế, góp phần quảng bá tinh hoa ẩm thực Việt ra thế giới.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Core Values -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Giá Trị Cốt Lõi</h2>
                <div class="gold-divider mx-auto"></div>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <div class="value-item p-4 h-100">
                    <div class="value-icon bg-soft-gold text-gold rounded-circle mx-auto mb-3">
                        <i class="fas fa-award fa-2x"></i>
                    </div>
                    <h4 class="h5 font-crimson fw-bold">Chất Lượng</h4>
                    <p class="mb-0 small">Sản phẩm đạt chuẩn, nguyên chất 100%</p>
                </div>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <div class="value-item p-4 h-100">
                    <div class="value-icon bg-soft-gold text-gold rounded-circle mx-auto mb-3">
                        <i class="fas fa-heart fa-2x"></i>
                    </div>
                    <h4 class="h5 font-crimson fw-bold">Sức Khỏe</h4>
                    <p class="mb-0 small">Tốt cho sức khỏe mọi lứa tuổi</p>
                </div>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <div class="value-item p-4 h-100">
                    <div class="value-icon bg-soft-gold text-gold rounded-circle mx-auto mb-3">
                        <i class="fas fa-hand-holding-heart fa-2x"></i>
                    </div>
                    <h4 class="h5 font-crimson fw-bold">Tận Tâm</h4>
                    <p class="mb-0 small">Phục vụ khách hàng chu đáo, tận tình</p>
                </div>
            </div>
            <div class="col-md-3 col-6 text-center mb-4">
                <div class="value-item p-4 h-100">
                    <div class="value-icon bg-soft-gold text-gold rounded-circle mx-auto mb-3">
                        <i class="fas fa-shield-alt fa-2x"></i>
                    </div>
                    <h4 class="h5 font-crimson fw-bold">Uy Tín</h4>
                    <p class="mb-0 small">Đặt chữ tín lên hàng đầu</p>
                </div>
            </div>
        </div>

        <!-- Fairy Tale Story -->
        <div class="row align-items-center g-5 my-5 pt-5">
            <div class="col-lg-6 order-lg-2">
                <div class="story-image position-relative">
                    <img src="demo/mockup/yen-dao.jpg" alt="Tổ yến trên vách đá" class="img-fluid rounded-3 shadow">
                    <div class="floating-badge bg-gold text-white p-3 rounded-3 position-absolute top-0 end-0 m-4">
                        <i class="fas fa-feather-alt me-2"></i>
                        <span class="font-playfair fst-italic">Truyền thuyết Yến Sào</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 order-lg-1">
                <div class="section-title mb-4">
                    <span class="text-gold fw-bold">Truyền Thuyết</span>
                    <h2 class="font-playfair fw-bold mb-3">Sự Tích Về Tổ Yến</h2>
                    <div class="gold-divider mb-4"></div>
                </div>
                <div class="story-content">
                    <p class="lead font-italic text-gold">
                        "Từ ngàn xưa, trên những vách đá cheo leo nơi biển đảo xa xôi, có loài chim yến tinh khôn chọn nơi đây làm tổ..."
                    </p>
                    <p>
                        Tương truyền rằng, vào thời vua chúa xưa, có một vị thuyền trưởng lạc vào vùng biển đảo hoang sơ. Khi kiệt sức, ông phát hiện ra những chiếc tổ chim lấp lánh trên vách đá. Sau khi thử dùng, sức khỏe ông hồi phục kỳ diệu. Từ đó, yến sào trở thành món quà quý dâng lên vua chúa.
                    </p>
                    <p>
                        Ngày nay, yến sào vẫn được xem là "vàng trắng" của biển cả, mang trong mình tinh hoa của đất trời và biển cả, là món quà sức khỏe quý giá từ thiên nhiên ban tặng.
                    </p>
                    <div class="mt-4">
                        <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-outline-gold">
                            <i class="fas fa-utensils me-2"></i>Khám phá sản phẩm
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Process -->
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Quy Trình Sản Xuất</h2>
                <div class="gold-divider mx-auto"></div>
            </div>
            <div class="col-12">
                <div class="process-steps">
                    <div class="process-step">
                        <div class="step-number bg-gold text-white rounded-circle">1</div>
                        <h4 class="h5 font-crimson fw-bold mt-3">Thu Hoạch Tổ Yến</h4>
                        <p>Thu hoạch thủ công từ các hang đá tự nhiên, đảm bảo an toàn cho chim yến</p>
                    </div>
                    <div class="process-step">
                        <div class="step-number bg-gold text-white rounded-circle">2</div>
                        <h4 class="h5 font-crimson fw-bold mt-3">Sơ Chế</h4>
                        <p>Làm sạch tổ yến thủ công bởi các nghệ nhân lành nghề</p>
                    </div>
                    <div class="process-step">
                        <div class="step-number bg-gold text-white rounded-circle">3</div>
                        <h4 class="h5 font-crimson fw-bold mt-3">Kiểm Định Chất Lượng</h4>
                        <p>Kiểm tra nghiêm ngặt theo tiêu chuẩn vệ sinh an toàn thực phẩm</p>
                    </div>
                    <div class="process-step">
                        <div class="step-number bg-gold text-white rounded-circle">4</div>
                        <h4 class="h5 font-crimson fw-bold mt-3">Đóng Gói & Phân Phối</h4>
                        <p>Đóng gói kỹ lưỡng và phân phối đến tay người tiêu dùng</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team Section -->
<section class="team-section section-padding bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Đội Ngũ Của Chúng Tôi</h2>
                <div class="gold-divider mx-auto"></div>
                <p class="lead mt-3">Đội ngũ chuyên nghiệp, tận tâm với nghề</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="team-card text-center">
                    <div class="team-image mb-3">
                        <img src="demo/mockup/team1.jpg" alt="Chuyên Gia Dinh Dưỡng" class="img-fluid rounded-circle">
                        <div class="team-social">
                            <a href="#" class="text-white"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                    <h4 class="h5 font-crimson fw-bold mb-1">Nguyễn Thị Hồng</h4>
                    <p class="text-gold small mb-2">Chuyên Gia Dinh Dưỡng</p>
                    <p class="small text-muted">15 năm kinh nghiệm trong ngành yến sào</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="team-card text-center">
                    <div class="team-image mb-3">
                        <img src="demo/mockup/team2.jpg" alt="Chuyên Gia Chế Biến" class="img-fluid rounded-circle">
                        <div class="team-social">
                            <a href="#" class="text-white"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                    <h4 class="h5 font-crimson fw-bold mb-1">Trần Văn Minh</h4>
                    <p class="text-gold small mb-2">Chuyên Gia Chế Biến</p>
                    <p class="small text-muted">12 năm kinh nghiệm chế biến yến sạch</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="team-card text-center">
                    <div class="team-image mb-3">
                        <img src="demo/mockup/team3.jpg" alt="Chuyên Gia Kiểm Định" class="img-fluid rounded-circle">
                        <div class="team-social">
                            <a href="#" class="text-white"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                    <h4 class="h5 font-crimson fw-bold mb-1">Lê Thị Thu Hà</h4>
                    <p class="text-gold small mb-2">Chuyên Gia Kiểm Định</p>
                    <p class="small text-muted">10 năm kinh nghiệm kiểm định chất lượng</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="team-card text-center">
                    <div class="team-image mb-3">
                        <img src="demo/mockup/team4.jpg" alt="Chuyên Gia Chăm Sóc Khách Hàng" class="img-fluid rounded-circle">
                        <div class="team-social">
                            <a href="#" class="text-white"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                    <h4 class="h5 font-crimson fw-bold mb-1">Phạm Văn Tú</h4>
                    <p class="text-gold small mb-2">Chăm Sóc Khách Hàng</p>
                    <p class="small text-muted">8 năm kinh nghiệm tư vấn sản phẩm</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="section-title font-playfair">Khách Hàng Nói Gì Về Chúng Tôi</h2>
                <div class="gold-divider mx-auto"></div>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="testimonial-card p-4 h-100">
                    <div class="testimonial-rating text-gold mb-3">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text mb-4">
                        "Sản phẩm yến sào của Happy Bird's Nest thực sự chất lượng. Gia đình tôi đã sử dụng hơn 2 năm nay và thấy sức khỏe cải thiện rõ rệt."
                    </p>
                    <div class="testimonial-author d-flex align-items-center">
                        <img src="demo/mockup/avatar1.jpg" alt="Chị Ngọc" class="rounded-circle me-3" width="60">
                        <div>
                            <h5 class="mb-0 font-crimson fw-bold">Chị Ngọc</h5>
                            <p class="text-muted small mb-0">Khách hàng thân thiết 2 năm</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="testimonial-card p-4 h-100">
                    <div class="testimonial-rating text-gold mb-3">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text mb-4">
                        "Tôi rất hài lòng với dịch vụ của Happy Bird's Nest. Sản phẩm đảm bảo chất lượng, nhân viên tư vấn nhiệt tình, giao hàng nhanh chóng."
                    </p>
                    <div class="testimonial-author d-flex align-items-center">
                        <img src="demo/mockup/avatar2.jpg" alt="Anh Minh" class="rounded-circle me-3" width="60">
                        <div>
                            <h5 class="mb-0 font-crimson fw-bold">Anh Minh</h5>
                            <p class="text-muted small mb-0">Doanh nhân tại Hà Nội</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mx-auto">
                <div class="testimonial-card p-4 h-100">
                    <div class="testimonial-rating text-gold mb-3">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="far fa-star"></i>
                    </div>
                    <p class="testimonial-text mb-4">
                        "Mua yến sào ở đây rất yên tâm về nguồn gốc xuất xứ. Tôi thường mua về biếu bố mẹ, bố mẹ tôi rất thích vì yến sạch, dễ chế biến."
                    </p>
                    <div class="testimonial-author d-flex align-items-center">
                        <img src="demo/mockup/avatar3.jpg" alt="Chị Hằng" class="rounded-circle me-3" width="60">
                        <div>
                            <h5 class="mb-0 font-crimson fw-bold">Chị Hằng</h5>
                            <p class="text-muted small mb-0">Nhân viên văn phòng</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
// Include CTA component
$cta_title = 'Đăng ký nhận tin khuyến mãi';
$cta_description = 'Nhận thông tin về sản phẩm mới và các chương trình khuyến mãi hấp dẫn';
include 'includes/components/cta-section.php';
?>

<style>
    /* About Page Specific Styles */
    
    .section-title {
        position: relative;
        display: inline-block;
        margin-bottom: 2rem;
    }
    
    .gold-divider {
        width: 80px;
        height: 3px;
        background: var(--gold);
        margin: 0.5rem auto 0;
    }
    
    .feature-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        margin-bottom: 1.5rem;
    }
    
    .bg-soft-gold {
        background-color: rgba(212, 175, 55, 0.1);
    }
    
    .value-icon {
        width: 80px;
        height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        transition: all 0.3s ease;
    }
    
    .value-item:hover .value-icon {
        transform: translateY(-5px);
    }
    
    .process-steps {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        position: relative;
        padding-top: 30px;
    }
    
    .process-steps::before {
        content: '';
        position: absolute;
        top: 60px;
        left: 10%;
        right: 10%;
        height: 2px;
        background: #e0e0e0;
        z-index: 1;
    }
    
    .process-step {
        flex: 0 0 calc(25% - 30px);
        text-align: center;
        position: relative;
        z-index: 2;
        padding: 0 15px;
    }
    
    .step-number {
        width: 60px;
        height: 60px;
        line-height: 60px;
        font-size: 1.5rem;
        font-weight: bold;
        margin: 0 auto 20px;
    }
    
    .team-card {
        background: white;
        padding: 30px 20px;
        border-radius: 10px;
        transition: all 0.3s ease;
        height: 100%;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .team-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }
    
    .team-image {
        position: relative;
        width: 150px;
        height: 150px;
        margin: 0 auto;
        border-radius: 50%;
        overflow: hidden;
        border: 5px solid white;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .team-social {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(212, 175, 55, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: all 0.3s ease;
    }
    
    .team-image:hover .team-social {
        opacity: 1;
    }
    
    .team-social a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        margin: 0 5px;
        transition: all 0.3s ease;
    }
    
    .team-social a:hover {
        background: white;
        color: var(--gold) !important;
        transform: translateY(-3px);
    }
    
    .testimonial-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        height: 100%;
        border: 1px solid #eee;
    }
    
    .testimonial-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .testimonial-rating {
        font-size: 1rem;
    }
    
    .testimonial-text {
        font-style: italic;
        color: #555;
    }
    
    .testimonial-author img {
        border: 3px solid var(--gold);
    }
    
    .experience-badge {
        width: 100px;
        height: 100px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    @media (max-width: 991.98px) {
        .process-step {
            flex: 0 0 calc(50% - 30px);
            margin-bottom: 30px;
        }
        
        .process-steps::before {
            display: none;
        }
    }
    
    @media (max-width: 767.98px) {
        .page-header {
            padding: 60px 0;
        }
        
        .page-header h1 {
            font-size: 2.2rem;
        }
        
        .process-step {
            flex: 0 0 100%;
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.8rem;
        }
    }
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
</script>

<?php
// Include footer
include 'includes/footer.php';
?>
