<?php
// Include configuration
require_once __DIR__ . '/config.php';
?>
    </main>

    <!-- Footer -->
    <footer id="footer-main" class="bg-dark text-white">
        <!-- Main Footer -->
        <div class="footer-main py-5">
            <div class="container">
                <div class="row g-4">
                    <!-- Company Info -->
                    <div class="col-lg-4 col-md-6">
                        <div class="footer-widget">
                            <div class="footer-logo mb-4">
                                <img src="<?php echo IMAGES_URL; ?>/logo.png" alt="<?php echo htmlspecialchars(SITE_NAME); ?>" style="height: 40px;">
                                <h4 class="font-playfair fw-bold text-gold mt-2"><?php echo htmlspecialchars(SITE_NAME); ?></h4>
                            </div>
                            <p class="text-light mb-4">
                                <?php echo htmlspecialchars(SITE_TAGLINE); ?>
                            </p>
                            <div class="social-links">
                                <a href="<?php echo htmlspecialchars(SOCIAL_FACEBOOK); ?>" class="social-link me-3" target="_blank">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="<?php echo htmlspecialchars(SOCIAL_INSTAGRAM); ?>" class="social-link me-3" target="_blank">
                                    <i class="fab fa-instagram"></i>
                                </a>
                                <a href="<?php echo htmlspecialchars(SOCIAL_YOUTUBE); ?>" class="social-link me-3" target="_blank">
                                    <i class="fab fa-youtube"></i>
                                </a>
                                <a href="<?php echo htmlspecialchars(SOCIAL_TIKTOK); ?>" class="social-link me-3" target="_blank">
                                    <i class="fab fa-tiktok"></i>
                                </a>
                                <a href="<?php echo htmlspecialchars(SOCIAL_ZALO); ?>" class="social-link" target="_blank">
                                    <i class="fas fa-comment-dots"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="col-lg-2 col-md-6">
                        <div class="footer-widget">
                            <h5 class="font-crimson fw-bold text-gold mb-4">Liên Kết</h5>
                            <ul class="footer-links list-unstyled">
                                <li class="mb-2"><a href="<?php echo SITE_URL; ?>" class="text-light text-decoration-none">Trang Chủ</a></li>
                                <li class="mb-2"><a href="<?php echo SITE_URL; ?>/about.php" class="text-light text-decoration-none">Giới Thiệu</a></li>
                                <li class="mb-2"><a href="<?php echo SITE_URL; ?>/products.php" class="text-light text-decoration-none">Sản Phẩm</a></li>
                                <li class="mb-2"><a href="<?php echo SITE_URL; ?>/news.php" class="text-light text-decoration-none">Tin Tức</a></li>
                                <li><a href="<?php echo SITE_URL; ?>/contact.php" class="text-light text-decoration-none">Liên Hệ</a></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Contact Info -->
                    <div class="col-lg-3 col-md-6">
                        <div class="footer-widget">
                            <h5 class="font-crimson fw-bold text-gold mb-4">Thông Tin Liên Hệ</h5>
                            <div class="contact-info">
                                <div class="contact-item d-flex align-items-start mb-3">
                                    <i class="fas fa-map-marker-alt text-gold me-3 mt-1"></i>
                                    <div>
                                        <strong>Địa chỉ:</strong><br>
                                        <span class="text-light"><?php echo htmlspecialchars(CONTACT_ADDRESS1); ?></span><br>
                                        <span class="text-light"><?php echo htmlspecialchars(CONTACT_ADDRESS2); ?></span>
                                    </div>
                                </div>
                                <div class="contact-item d-flex align-items-center mb-3">
                                    <i class="fas fa-phone text-gold me-3"></i>
                                    <div>
                                        <span class="text-light"><?php echo htmlspecialchars(CONTACT_PHONE); ?></span>
                                    </div>
                                </div>
                                <div class="contact-item d-flex align-items-center mb-3">
                                    <i class="fas fa-envelope text-gold me-3"></i>
                                    <div>
                                        <span class="text-light"><?php echo htmlspecialchars(CONTACT_EMAIL); ?></span>
                                    </div>
                                </div>
                                <div class="contact-item d-flex align-items-start">
                                    <i class="fas fa-clock text-gold me-3 mt-1"></i>
                                    <div>
                                        <strong>Giờ làm việc:</strong><br>
                                        <span class="text-light">T2-T6: <?php echo htmlspecialchars(BUSINESS_HOURS_WEEKDAYS); ?></span><br>
                                        <span class="text-light">T7-CN: <?php echo htmlspecialchars(BUSINESS_HOURS_WEEKENDS); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Newsletter -->
                    <div class="col-lg-3 col-md-6">
                        <div class="footer-widget">
                            <h5 class="font-crimson fw-bold text-gold mb-4">Đăng Ký Nhận Tin</h5>
                            <p class="text-light mb-3">Đăng ký để nhận thông tin khuyến mãi mới nhất từ chúng tôi</p>
                            <form class="newsletter-form">
                                <div class="input-group mb-3">
                                    <input type="email" class="form-control bg-transparent text-white border-secondary" placeholder="Email của bạn" aria-label="Email" aria-describedby="button-addon2">
                                    <button class="btn btn-gold" type="button" id="button-addon2">Gửi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Store Links -->
        <div class="store-links bg-gradient-gold py-4">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <h6 class="font-crimson fw-bold text-white mb-2">Mua Hàng Online</h6>
                    </div>
                    <div class="col-md-9">
                        <div class="row text-center">
                            <div class="col-6 col-md-3 mb-3 mb-md-0">
                                <a href="#" class="store-link d-block" target="_blank">
                                    <img src="<?php echo IMAGES_URL; ?>/shopee.png" alt="Shopee" class="store-logo img-fluid" style="max-height: 40px;">
                                    <div class="mt-2 text-white">Shopee Mall</div>
                                </a>
                            </div>
                            <div class="col-6 col-md-3 mb-3 mb-md-0">
                                <a href="#" class="store-link d-block" target="_blank">
                                    <img src="<?php echo IMAGES_URL; ?>/lazada.png" alt="Lazada" class="store-logo img-fluid" style="max-height: 40px;">
                                    <div class="mt-2 text-white">Lazada Mall</div>
                                </a>
                            </div>
                            <div class="col-6 col-md-3 mb-3 mb-md-0">
                                <a href="#" class="store-link d-block" target="_blank">
                                    <img src="<?php echo IMAGES_URL; ?>/tiki.png" alt="Tiki" class="store-logo img-fluid" style="max-height: 40px;">
                                    <div class="mt-2 text-white">Tiki Trading</div>
                                </a>
                            </div>
                            <div class="col-6 col-md-3">
                                <a href="#" class="store-link d-block" data-bs-toggle="modal" data-bs-target="#officialStoreModal">
                                    <img src="<?php echo IMAGES_URL; ?>/store.png" alt="Official Store" class="store-logo img-fluid" style="max-height: 40px;">
                                    <div class="mt-2 text-white">Cửa Hàng Chính Thức</div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Copyright -->
        <div class="copyright bg-dark py-3">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <p class="mb-0 text-center text-md-start">
                            &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(SITE_NAME); ?>. Tất cả quyền được bảo lưu. 
                            <a href="<?php echo SITE_URL; ?>/chinh-sach-bao-mat.php" class="text-gold ms-2">Chính sách bảo mật</a> | 
                            <a href="<?php echo SITE_URL; ?>/dieu-khoan-su-dung.php" class="text-gold">Điều khoản sử dụng</a> | 
                            <a href="<?php echo SITE_URL; ?>/chinh-sach-doi-tra.php" class="text-gold">Chính sách đổi trả</a>
                        </p>
                    </div>
                    <div class="col-md-4 mt-3 mt-md-0">
                        <div class="payment-methods text-center text-md-end">
                            <span class="text-light me-2">Thanh toán:</span>
                            <img src="<?php echo IMAGES_URL; ?>/visa.png" alt="Visa" class="payment-logo me-2">
                            <img src="<?php echo IMAGES_URL; ?>/mastercard.png" alt="Mastercard" class="payment-logo me-2">
                            <img src="<?php echo IMAGES_URL; ?>/momo.png" alt="MoMo" class="payment-logo">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

<!-- Official Store Modal -->
<div class="modal fade" id="officialStoreModal" tabindex="-1" aria-labelledby="officialStoreModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0">
                <h5 class="modal-title font-playfair fw-bold text-gold" id="officialStoreModalLabel">
                    Cửa Hàng Chính Thức
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="demo/mockup/yensao.png" alt="QR Code" class="img-fluid mb-3" style="max-width: 200px;">
                <p class="font-playfair">Quét mã QR để truy cập cửa hàng chính thức</p>
                <div class="d-grid">
                    <a href="#" class="btn btn-gold">Truy Cập Ngay</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Back to Top Button -->
<button id="backToTop" class="btn btn-gold position-fixed" style="bottom: 30px; right: 30px; z-index: 1000; border-radius: 50%; width: 50px; height: 50px; display: none;">
    <i class="fas fa-arrow-up"></i>
</button>

<style>
    .footer-main {
        background: linear-gradient(135deg, #1a1a1a 0%, #2c2c2c 100%);
    }

    .footer-widget h5 {
        position: relative;
        padding-bottom: 10px;
    }

    .footer-widget h5::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 50px;
        height: 2px;
        background: var(--metallic-gold);
    }

    .footer-links li {
        margin-bottom: 8px;
    }

    .footer-links a {
        color: #ccc;
        text-decoration: none;
        transition: all 0.3s ease;
        font-weight: 400;
    }

    .footer-links a:hover {
        color: var(--primary-gold);
        padding-left: 5px;
    }

    .social-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: rgba(212, 175, 55, 0.1);
        color: var(--primary-gold);
        border-radius: 50%;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .social-link:hover {
        background: var(--metallic-gold);
        color: white;
        transform: translateY(-3px);
    }

    .contact-info a {
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .contact-info a:hover {
        color: var(--primary-gold) !important;
    }

    .store-link {
        display: block;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .store-link:hover {
        transform: translateY(-5px);
    }

    .store-logo {
        height: 40px;
        width: auto;
        filter: brightness(0) invert(1);
        transition: all 0.3s ease;
    }

    .store-link:hover .store-logo {
        filter: none;
    }

    .payment-logo {
        height: 25px;
        width: auto;
    }

    .copyright {
        border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    .copyright a {
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .copyright a:hover {
        color: var(--secondary-gold) !important;
    }

    #backToTop {
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }

    #backToTop.show {
        opacity: 1;
        visibility: visible;
    }

    #backToTop:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
    }

    @media (max-width: 768px) {
        .footer-main {
            padding: 3rem 0 !important;
        }
        
        .store-links {
            padding: 2rem 0 !important;
        }
        
        .store-logo {
            height: 30px;
        }
        
        .payment-logo {
            height: 20px;
        }
        
        #backToTop {
            bottom: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
        }
    }
</style>

    <!-- jQuery (load first) -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

    <!-- Custom JS -->
    <script>
        // Preloader
        $(window).on('load', function() {
            setTimeout(function() {
                $('#preloader').fadeOut('slow');
            }, 500);
        });

        // Smooth scrolling
        $('a[href^="#"]').on('click', function(event) {
            var target = $(this.getAttribute('href'));
            if (target.length) {
                event.preventDefault();
                $('html, body').stop().animate({
                    scrollTop: target.offset().top - 100
                }, 1000);
            }
        });

        // Header scroll effect
        var prevScrollPos = $(window).scrollTop();
        $(window).on('scroll', function() {
            var currentScrollPos = $(window).scrollTop();
            if (Math.abs(prevScrollPos - currentScrollPos) <= 50) {
                return;
            }
            if (prevScrollPos > currentScrollPos) {
                $('#header-main').removeClass("animate__fadeOutUp");
                $('#header-main').addClass("animate__animated animate__fadeInDown");
            } else {
                $('#header-main').removeClass("animate__fadeInDown");
                $('#header-main').addClass("animate__animated animate__fadeOutUp");
            }
            prevScrollPos = currentScrollPos;
        });

        // Back to Top Button
        $(window).scroll(function() {
            if ($(this).scrollTop() > 300) {
                $('#backToTop').addClass('show');
            } else {
                $('#backToTop').removeClass('show');
            }
        });

        $('#backToTop').click(function() {
            $('html, body').animate({scrollTop: 0}, 800);
            return false;
        });
    </script>
</body>
</html>
