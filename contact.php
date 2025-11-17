<?php
// Include authentication functions
require_once __DIR__ . '/auth/auth.php';

// Set page title
$page_title = 'Liên Hệ';
$current_page = 'Liên Hệ';

// Get database connection
$db = getConnection();

// Include header
include __DIR__ . '/includes/header.php';

// Fetch contact information
$stmt = $db->prepare("SELECT * FROM site_settings WHERE setting_key = 'contact_info'");
$stmt->execute();
$contact_info = $stmt->fetch(PDO::FETCH_ASSOC);

// Decode JSON data if exists
$contact_data = $contact_info ? json_decode($contact_info['setting_value'], true) : [
    'address1' => '123 Đường Số 1, Phường 2',
    'address2' => 'Quận 3, TP. Hồ Chí Minh',
    'phone' => '0909 123 456',
    'email' => 'info@happybirdnest.com',
    'business_hours_weekdays' => '8:00 - 17:00',
    'business_hours_weekends' => '8:00 - 12:00',
    'social_facebook' => '#',
    'social_zalo' => '#',
    'social_youtube' => '#',
    'social_tiktok' => '#'
];

// Fetch office locations
$office_locations = $db->query("
    SELECT * FROM office_locations 
    WHERE is_active = TRUE 
    ORDER BY display_order, location_name
");

// Handle form submission
$form_submitted = false;
$form_errors = [];
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    $form_data = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
        'phone' => trim($_POST['phone'] ?? ''),
        'subject' => trim($_POST['subject'] ?? ''),
        'message' => trim($_POST['message'] ?? '')
    ];
    
    // Validate input
    if (empty($form_data['name'])) {
        $form_errors['name'] = 'Vui lòng nhập họ tên';
    }
    
    if (empty($form_data['email']) || !filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $form_errors['email'] = 'Vui lòng nhập địa chỉ email hợp lệ';
    }
    
    if (empty($form_data['phone'])) {
        $form_errors['phone'] = 'Vui lòng nhập số điện thoại';
    }
    
    if (empty($form_data['subject'])) {
        $form_errors['subject'] = 'Vui lòng nhập tiêu đề';
    }
    
    if (empty($form_data['message'])) {
        $form_errors['message'] = 'Vui lòng nhập nội dung liên hệ';
    }
    
    // If no errors, process the form
    if (empty($form_errors)) {
        // Here you would typically send an email or save to database
        // For now, we'll just set a success message
        $form_submitted = true;
        
        // Reset form data
        $form_data = [
            'name' => '',
            'email' => '',
            'phone' => '',
            'subject' => '',
            'message' => ''
        ];
    }
}
?>

<!-- Page Header -->
<?php
$page_title = 'Liên Hệ';
$current_page = 'Liên Hệ';
include 'includes/components/page-header.php';
?>

<!-- Contact Section -->
<section class="contact-section py-5">
    <div class="container">
        <?php if ($form_submitted): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <div>
                        <h5 class="alert-heading mb-1">Gửi thành công!</h5>
                        <p class="mb-0">Cảm ơn bạn đã liên hệ với chúng tôi. Chúng tôi sẽ phản hồi lại bạn trong thời gian sớm nhất.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="row g-5">
            <!-- Contact Information -->
            <div class="col-lg-5">
                <div class="contact-info bg-light p-4 p-lg-5 h-100 rounded-3">
                    <h2 class="h3 font-playfair fw-bold mb-4">Thông Tin Liên Hệ</h2>
                    <p class="mb-5">Chúng tôi luôn sẵn sàng lắng nghe và hỗ trợ bạn. Hãy liên hệ với chúng tôi qua các thông tin dưới đây hoặc điền vào biểu mẫu bên cạnh.</p>
                    
                    <div class="contact-details">
                        <div class="contact-item d-flex mb-4">
                            <div class="contact-icon bg-gold text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="ms-4">
                                <h5 class="h6 fw-bold mb-1">Địa Chỉ</h5>
                                <p class="mb-0"><?php echo htmlspecialchars($contact_data['address1']); ?><br><?php echo htmlspecialchars($contact_data['address2']); ?></p>
                            </div>
                        </div>
                        
                        <div class="contact-item d-flex mb-4">
                            <div class="contact-icon bg-gold text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="ms-4">
                                <h5 class="h6 fw-bold mb-1">Điện Thoại</h5>
                                <p class="mb-0">
                                    <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $contact_data['phone']); ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($contact_data['phone']); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                        
                        <div class="contact-item d-flex mb-4">
                            <div class="contact-icon bg-gold text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="ms-4">
                                <h5 class="h6 fw-bold mb-1">Email</h5>
                                <p class="mb-0">
                                    <a href="mailto:<?php echo htmlspecialchars($contact_data['email']); ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($contact_data['email']); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                        
                        <div class="contact-item d-flex">
                            <div class="contact-icon bg-gold text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; min-width: 50px;">
                                <i class="far fa-clock"></i>
                            </div>
                            <div class="ms-4">
                                <h5 class="h6 fw-bold mb-1">Giờ Làm Việc</h5>
                                <p class="mb-0">
                                    <span class="d-block">Thứ 2 - Thứ 6: <?php echo htmlspecialchars($contact_data['business_hours_weekdays']); ?></span>
                                    <span class="d-block">Thứ 7 - Chủ Nhật: <?php echo htmlspecialchars($contact_data['business_hours_weekends']); ?></span>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="social-links mt-5">
                        <h5 class="h6 fw-bold mb-3">Theo Dõi Chúng Tôi</h5>
                        <div class="d-flex gap-3">
                            <a href="<?php echo htmlspecialchars($contact_data['social_facebook']); ?>" class="social-link d-flex align-items-center justify-content-center rounded-circle" target="_blank" style="width: 40px; height: 40px; background-color: #3b5998;">
                                <i class="fab fa-facebook-f text-white"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($contact_data['social_zalo']); ?>" class="social-link d-flex align-items-center justify-content-center rounded-circle" target="_blank" style="width: 40px; height: 40px; background-color: #0068ff;">
                                <i class="fas fa-comment-dots text-white"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($contact_data['social_youtube']); ?>" class="social-link d-flex align-items-center justify-content-center rounded-circle" target="_blank" style="width: 40px; height: 40px; background-color: #ff0000;">
                                <i class="fab fa-youtube text-white"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($contact_data['social_tiktok']); ?>" class="social-link d-flex align-items-center justify-content-center rounded-circle" target="_blank" style="width: 40px; height: 40px; background-color: #000000;">
                                <i class="fab fa-tiktok text-white"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="col-lg-7">
                <div class="contact-form">
                    <h2 class="h3 font-playfair fw-bold mb-4">Gửi Tin Nhắn Cho Chúng Tôi</h2>
                    <p class="mb-4">Điền vào biểu mẫu dưới đây và chúng tôi sẽ liên hệ lại với bạn trong thời gian sớm nhất.</p>
                    
                    <form method="POST" action="" id="contactForm">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name" class="form-label fw-semibold">Họ và Tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-lg <?php echo isset($form_errors['name']) ? 'is-invalid' : ''; ?>" 
                                           id="name" name="name" value="<?php echo htmlspecialchars($form_data['name']); ?>" required>
                                    <?php if (isset($form_errors['name'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($form_errors['name']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control form-control-lg <?php echo isset($form_errors['email']) ? 'is-invalid' : ''; ?>" 
                                           id="email" name="email" value="<?php echo htmlspecialchars($form_data['email']); ?>" required>
                                    <?php if (isset($form_errors['email'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($form_errors['email']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="phone" class="form-label fw-semibold">Số Điện Thoại <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control form-control-lg <?php echo isset($form_errors['phone']) ? 'is-invalid' : ''; ?>" 
                                           id="phone" name="phone" value="<?php echo htmlspecialchars($form_data['phone']); ?>" required>
                                    <?php if (isset($form_errors['phone'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($form_errors['phone']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="subject" class="form-label fw-semibold">Tiêu Đề <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-lg <?php echo isset($form_errors['subject']) ? 'is-invalid' : ''; ?>" 
                                           id="subject" name="subject" value="<?php echo htmlspecialchars($form_data['subject']); ?>" required>
                                    <?php if (isset($form_errors['subject'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($form_errors['subject']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="message" class="form-label fw-semibold">Nội Dung <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-lg <?php echo isset($form_errors['message']) ? 'is-invalid' : ''; ?>" 
                                              id="message" name="message" rows="5" required><?php echo htmlspecialchars($form_data['message']); ?></textarea>
                                    <?php if (isset($form_errors['message'])): ?>
                                        <div class="invalid-feedback">
                                            <?php echo htmlspecialchars($form_errors['message']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" class="btn btn-gold btn-lg px-5">
                                    <i class="far fa-paper-plane me-2"></i> Gửi Tin Nhắn
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="map-section bg-light py-5">
    <div class="container">
        <?php if (!empty($office_locations)): ?>
            <div class="row g-4">
                <?php foreach ($office_locations as $location): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="office-location h-100 p-4 bg-white rounded-3 shadow-sm">
                            <div class="d-flex align-items-center mb-3">
                                <div class="location-icon bg-gold text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <h3 class="h5 mb-0 ms-3"><?php echo htmlspecialchars($location['location_name']); ?></h3>
                            </div>
                            <div class="location-details">
                                <?php if (!empty($location['address'])): ?>
                                    <p class="mb-2"><i class="fas fa-map-marker-alt text-gold me-2"></i> <?php echo nl2br(htmlspecialchars($location['address'])); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($location['phone'])): ?>
                                    <p class="mb-2"><i class="fas fa-phone-alt text-gold me-2"></i> 
                                        <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $location['phone']); ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($location['phone']); ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($location['email'])): ?>
                                    <p class="mb-2"><i class="fas fa-envelope text-gold me-2"></i> 
                                        <a href="mailto:<?php echo htmlspecialchars($location['email']); ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($location['email']); ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($location['business_hours'])): ?>
                                    <p class="mb-0"><i class="far fa-clock text-gold me-2"></i> <?php echo htmlspecialchars($location['business_hours']); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($location['map_embed_code'])): ?>
                                <div class="mt-3 ratio ratio-16x9">
                                    <?php echo $location['map_embed_code']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.3192820143014!2d106.66408537488819!3d10.78683598936348!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752ed2392c44df%3A0xd2ecb62e0d050fe9!2sFPT-Aptech%20Computer%20Education%20HCM!5e0!3m2!1svi!2s!4v1697000000000!5m2!1svi!2s" 
                    style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</section>

<!-- CTA Section -->
<?php
$cta_title = 'Bạn Cần Tư Vấn Thêm?';
$cta_description = 'Đội ngũ tư vấn viên của chúng tôi luôn sẵn sàng hỗ trợ bạn 24/7. Hãy liên hệ ngay hôm nay!';
$cta_button = 'Liên Hệ Ngay';
$cta_link = 'contact.php';
include 'includes/components/cta-section.php';
?>

<style>
    .contact-section {
        position: relative;
        z-index: 1;
    }
    
    .contact-info {
        position: relative;
        z-index: 1;
        box-shadow: 0 0 30px rgba(0, 0, 0, 0.05);
    }
    
    .contact-icon {
        width: 50px;
        height: 50px;
        font-size: 1.25rem;
        transition: all 0.3s ease;
    }
    
    .social-link {
        width: 40px;
        height: 40px;
        color: white;
        transition: all 0.3s ease;
    }
    
    .social-link:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .form-control, .form-select {
        height: 50px;
        padding: 0.5rem 1rem;
        border: 1px solid #e0e0e0;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.1);
    }
    
    textarea.form-control {
        height: auto !important;
        min-height: 150px;
    }
    
    .btn-gold {
        padding: 0.75rem 2rem;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-gold:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
    }
    
    .map-section {
        background-color: #f8f9fa;
    }
    
    @media (max-width: 991.98px) {
        .contact-info {
            margin-bottom: 3rem;
        }
        
        .btn-gold {
            width: 100%;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Phone number formatting
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
            e.target.value = !x[2] ? x[1] : x[1] + ' ' + x[2] + (x[3] ? ' ' + x[3] : '');
        });
    }
    
    // Form validation
    const form = document.getElementById('contactForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let valid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('is-invalid');
                    
                    // Add error message if not exists
                    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('invalid-feedback')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'invalid-feedback';
                        errorDiv.textContent = 'Trường này là bắt buộc';
                        field.parentNode.insertBefore(errorDiv, field.nextSibling);
                    }
                }
            });
            
            if (!valid) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    }
});
</script>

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
