<?php
/**
 * Settings Management
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Cài Đặt';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Cài Đặt']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        // Handle contact_info update
        if (isset($_POST['contact_info'])) {
            $contact_info = [
                'address1' => trim($_POST['address1'] ?? ''),
                'address2' => trim($_POST['address2'] ?? ''),
                'phone' => trim($_POST['phone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'business_hours_weekdays' => trim($_POST['business_hours_weekdays'] ?? ''),
                'business_hours_weekends' => trim($_POST['business_hours_weekends'] ?? ''),
                'social_facebook' => trim($_POST['social_facebook'] ?? ''),
                'social_zalo' => trim($_POST['social_zalo'] ?? ''),
                'social_youtube' => trim($_POST['social_youtube'] ?? ''),
                'social_tiktok' => trim($_POST['social_tiktok'] ?? ''),
                'social_instagram' => trim($_POST['social_instagram'] ?? '')
            ];
            
            $json_value = json_encode($contact_info, JSON_UNESCAPED_UNICODE);
            
            // Check if setting exists
            $check = $db->prepare("SELECT setting_id FROM site_settings WHERE setting_key = 'contact_info'");
            $check->execute();
            
            if ($check->fetch()) {
                // Update existing
                $stmt = $db->prepare("UPDATE site_settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = 'contact_info'");
            } else {
                // Insert new
                $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('contact_info', :value)");
            }
            $stmt->execute([':value' => $json_value]);
        }
        
        // Handle SEO settings
        if (isset($_POST['seo_settings'])) {
            $seo_settings = [
                'site_keywords' => trim($_POST['site_keywords'] ?? ''),
                'site_description' => trim($_POST['site_description'] ?? ''),
                'google_analytics_id' => trim($_POST['google_analytics_id'] ?? '')
            ];
            
            $json_value = json_encode($seo_settings, JSON_UNESCAPED_UNICODE);
            
            $check = $db->prepare("SELECT setting_id FROM site_settings WHERE setting_key = 'seo_settings'");
            $check->execute();
            
            if ($check->fetch()) {
                $stmt = $db->prepare("UPDATE site_settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = 'seo_settings'");
            } else {
                $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('seo_settings', :value)");
            }
            $stmt->execute([':value' => $json_value]);
        }
        
        $db->commit();
        $success_message = 'Đã cập nhật cài đặt thành công!';
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Settings Update Error: " . $e->getMessage());
        $error_message = 'Đã xảy ra lỗi khi cập nhật cài đặt. Vui lòng thử lại.';
    }
}

// Load existing settings
try {
    // Load contact_info
    $contact_stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'contact_info'");
    $contact_stmt->execute();
    $contact_data = $contact_stmt->fetch(PDO::FETCH_ASSOC);
    $contact_info = $contact_data ? json_decode($contact_data['setting_value'], true) : [
        'address1' => '',
        'address2' => '',
        'phone' => '',
        'email' => '',
        'business_hours_weekdays' => '',
        'business_hours_weekends' => '',
        'social_facebook' => '',
        'social_zalo' => '',
        'social_youtube' => '',
        'social_tiktok' => '',
        'social_instagram' => ''
    ];
    
    // Load SEO settings
    $seo_stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'seo_settings'");
    $seo_stmt->execute();
    $seo_data = $seo_stmt->fetch(PDO::FETCH_ASSOC);
    $seo_settings = $seo_data ? json_decode($seo_data['setting_value'], true) : [
        'site_keywords' => '',
        'site_description' => '',
        'google_analytics_id' => ''
    ];
    
} catch (PDOException $e) {
    error_log("Settings Load Error: " . $e->getMessage());
    $contact_info = [];
    $seo_settings = [];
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
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Cài Đặt Hệ Thống</h2>
        <p class="text-muted mb-0">Quản lý các cài đặt chung của website</p>
    </div>
</div>

<form method="POST" action="" id="settingsForm">
    <!-- Contact Information -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 font-crimson fw-semibold">
                <i class="fas fa-address-card me-2"></i>Thông Tin Liên Hệ
            </h5>
        </div>
        <div class="card-body">
            <input type="hidden" name="contact_info" value="1">
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Địa Chỉ 1</label>
                    <input type="text" 
                           class="form-control" 
                           name="address1"
                           value="<?php echo htmlspecialchars($contact_info['address1'] ?? ''); ?>"
                           placeholder="VD: 123 Đường Số 1, Phường 2">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Địa Chỉ 2</label>
                    <input type="text" 
                           class="form-control" 
                           name="address2"
                           value="<?php echo htmlspecialchars($contact_info['address2'] ?? ''); ?>"
                           placeholder="VD: Quận 3, TP. Hồ Chí Minh">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Số Điện Thoại</label>
                    <input type="text" 
                           class="form-control" 
                           name="phone"
                           value="<?php echo htmlspecialchars($contact_info['phone'] ?? ''); ?>"
                           placeholder="VD: 0909 123 456">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" 
                           class="form-control" 
                           name="email"
                           value="<?php echo htmlspecialchars($contact_info['email'] ?? ''); ?>"
                           placeholder="VD: info@happybirdnest.com">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Giờ Làm Việc (Ngày Thường)</label>
                    <input type="text" 
                           class="form-control" 
                           name="business_hours_weekdays"
                           value="<?php echo htmlspecialchars($contact_info['business_hours_weekdays'] ?? ''); ?>"
                           placeholder="VD: 8:00 - 17:00">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Giờ Làm Việc (Cuối Tuần)</label>
                    <input type="text" 
                           class="form-control" 
                           name="business_hours_weekends"
                           value="<?php echo htmlspecialchars($contact_info['business_hours_weekends'] ?? ''); ?>"
                           placeholder="VD: 8:00 - 12:00">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Social Media Links -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 font-crimson fw-semibold">
                <i class="fas fa-share-alt me-2"></i>Mạng Xã Hội
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fab fa-facebook me-2 text-primary"></i>Facebook
                    </label>
                    <input type="url" 
                           class="form-control" 
                           name="social_facebook"
                           value="<?php echo htmlspecialchars($contact_info['social_facebook'] ?? ''); ?>"
                           placeholder="https://facebook.com/happybirdnest">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fab fa-instagram me-2 text-danger"></i>Instagram
                    </label>
                    <input type="url" 
                           class="form-control" 
                           name="social_instagram"
                           value="<?php echo htmlspecialchars($contact_info['social_instagram'] ?? ''); ?>"
                           placeholder="https://instagram.com/happybirdnest">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fab fa-youtube me-2 text-danger"></i>YouTube
                    </label>
                    <input type="url" 
                           class="form-control" 
                           name="social_youtube"
                           value="<?php echo htmlspecialchars($contact_info['social_youtube'] ?? ''); ?>"
                           placeholder="https://youtube.com/@happybirdnest">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fab fa-tiktok me-2"></i>TikTok
                    </label>
                    <input type="url" 
                           class="form-control" 
                           name="social_tiktok"
                           value="<?php echo htmlspecialchars($contact_info['social_tiktok'] ?? ''); ?>"
                           placeholder="https://tiktok.com/@happybirdnest">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Zalo</label>
                    <input type="text" 
                           class="form-control" 
                           name="social_zalo"
                           value="<?php echo htmlspecialchars($contact_info['social_zalo'] ?? ''); ?>"
                           placeholder="https://zalo.me/0909123456">
                </div>
            </div>
        </div>
    </div>
    
    <!-- SEO Settings -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0 font-crimson fw-semibold">
                <i class="fas fa-search me-2"></i>Cài Đặt SEO
            </h5>
        </div>
        <div class="card-body">
            <input type="hidden" name="seo_settings" value="1">
            
            <div class="mb-3">
                <label class="form-label fw-semibold">Từ Khóa (Keywords)</label>
                <input type="text" 
                       class="form-control" 
                       name="site_keywords"
                       value="<?php echo htmlspecialchars($seo_settings['site_keywords'] ?? ''); ?>"
                       placeholder="VD: yến sào, yến sào cao cấp, yến sào Việt Nam">
                <small class="text-muted">Phân cách bằng dấu phẩy</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">Mô Tả (Description)</label>
                <textarea class="form-control" 
                          name="site_description" 
                          rows="3"
                          placeholder="Mô tả ngắn về website..."><?php echo htmlspecialchars($seo_settings['site_description'] ?? ''); ?></textarea>
                <small class="text-muted">Tối đa 160 ký tự</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">Google Analytics ID</label>
                <input type="text" 
                       class="form-control" 
                       name="google_analytics_id"
                       value="<?php echo htmlspecialchars($seo_settings['google_analytics_id'] ?? ''); ?>"
                       placeholder="VD: UA-XXXXX-Y hoặc G-XXXXXXXXXX">
            </div>
        </div>
    </div>
    
    <!-- Submit Button -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <button type="submit" class="btn btn-gold">
                <i class="fas fa-save me-2"></i>Lưu Cài Đặt
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

