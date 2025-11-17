<?php
/**
 * News Image Management
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get news ID
$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($news_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get news info
try {
    $news_stmt = $db->prepare("SELECT news_id, title FROM news WHERE news_id = :id");
    $news_stmt->execute(['id' => $news_id]);
    $news = $news_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$news) {
        header('Location: index.php?error=not_found');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get News Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle delete image
if (isset($_GET['delete']) && $_GET['delete'] == 1) {
    try {
        // Get current image URL before deleting
        $current_stmt = $db->prepare("SELECT featured_image FROM news WHERE news_id = :id");
        $current_stmt->execute(['id' => $news_id]);
        $current = $current_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($current && !empty($current['featured_image'])) {
            // Delete from database
            $delete_stmt = $db->prepare("UPDATE news SET featured_image = NULL WHERE news_id = :id");
            $delete_stmt->execute(['id' => $news_id]);
            
            // Delete file if exists
            $file_path = __DIR__ . '/../../' . $current['featured_image'];
            if (file_exists($file_path) && strpos($current['featured_image'], 'demo/') === false) {
                @unlink($file_path);
            }
            
            header('Location: images.php?id=' . $news_id . '&success=deleted');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Delete Image Error: " . $e->getMessage());
        header('Location: images.php?id=' . $news_id . '&error=delete_failed');
        exit;
    }
}

// Handle upload image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $errors = [];
    
    // Check if file was uploaded
    if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['image']['name'];
        $file_type = $_FILES['image']['type'];
        $file_size = $_FILES['image']['size'];
        $tmp_name = $_FILES['image']['tmp_name'];
        
        // Allowed image types
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validate file type
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "File không đúng định dạng. Chỉ chấp nhận JPG, PNG, GIF, WEBP.";
        }
        
        // Validate file size
        if ($file_size > $max_size) {
            $errors[] = "File quá lớn. Kích thước tối đa là 5MB.";
        }
        
        if (empty($errors)) {
            // Create upload directory if not exists
            $upload_dir = __DIR__ . '/../../uploads/news/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_filename = 'news_' . $news_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            $image_url = 'uploads/news/' . $new_filename;
            
            // Delete old image if exists
            $old_stmt = $db->prepare("SELECT featured_image FROM news WHERE news_id = :id");
            $old_stmt->execute(['id' => $news_id]);
            $old_image = $old_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($old_image && !empty($old_image['featured_image'])) {
                $old_file_path = __DIR__ . '/../../' . $old_image['featured_image'];
                if (file_exists($old_file_path) && strpos($old_image['featured_image'], 'demo/') === false) {
                    @unlink($old_file_path);
                }
            }
            
            // Move uploaded file
            if (move_uploaded_file($tmp_name, $upload_path)) {
                try {
                    // Update database
                    $update_stmt = $db->prepare("UPDATE news SET featured_image = :featured_image WHERE news_id = :news_id");
                    $update_stmt->execute([
                        'featured_image' => $image_url,
                        'news_id' => $news_id
                    ]);
                    
                    $success_message = 'Đã upload ảnh thành công!';
                } catch (PDOException $e) {
                    error_log("Update Image Error: " . $e->getMessage());
                    @unlink($upload_path); // Delete uploaded file if DB update fails
                    $error_message = 'Không thể lưu thông tin ảnh vào database.';
                }
            } else {
                $error_message = 'Không thể upload file.';
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    } else {
        $error_message = 'Lỗi khi upload file.';
    }
}

// Success/Error messages from GET
if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa ảnh thành công!',
        'uploaded' => 'Đã upload ảnh thành công!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa ảnh. Vui lòng thử lại.',
        'upload_failed' => 'Không thể upload ảnh. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

// Get current image
try {
    $image_stmt = $db->prepare("SELECT featured_image FROM news WHERE news_id = :id");
    $image_stmt->execute(['id' => $news_id]);
    $current_image = $image_stmt->fetch(PDO::FETCH_ASSOC);
    $image_url = $current_image['featured_image'] ?? '';
} catch (PDOException $e) {
    error_log("Get Image Error: " . $e->getMessage());
    $image_url = '';
}

// Helper function to fix image URL
function fixImageUrl($url) {
    if (empty($url)) return '/Happy_BirdNest/assets/images/placeholder.jpg';
    
    // If it's already a full URL, use it as is
    if (preg_match('/^https?:\/\//', $url)) {
        return $url;
    }
    // If it starts with /, check if we need to add Happy_BirdNest
    elseif (strpos($url, '/') === 0) {
        // For localhost, might need to add Happy_BirdNest
        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                return '/Happy_BirdNest' . $url;
            }
        }
        return $url;
    }
    // Otherwise, add leading slash
    else {
        $url = '/' . ltrim($url, '/');
        // For localhost, might need to add Happy_BirdNest
        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                $url = '/Happy_BirdNest' . $url;
            }
        }
        return $url;
    }
}

// Set page title and breadcrumbs
$page_title = 'Quản Lý Hình Ảnh - ' . htmlspecialchars($news['title']);
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Tin Tức'],
    ['url' => 'edit.php?id=' . $news_id, 'label' => 'Sửa Tin Tức'],
    ['url' => 'images.php?id=' . $news_id, 'label' => 'Quản Lý Ảnh']
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-content">
    <div class="container-fluid">
        <!-- Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Upload Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-image me-2 text-gold"></i>
                    Upload Ảnh Đại Diện
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chọn ảnh</label>
                        <input type="file" 
                               class="form-control" 
                               name="image" 
                               accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                               required>
                        <small class="text-muted">Định dạng: JPG, PNG, GIF, WEBP. Kích thước tối đa: 5MB</small>
                    </div>
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-upload me-2"></i>Upload Ảnh
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Current Image -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-image me-2 text-gold"></i>
                    Ảnh Hiện Tại
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($image_url)): ?>
                    <div class="text-center mb-3">
                        <img src="<?php echo htmlspecialchars(fixImageUrl($image_url)); ?>" 
                             alt="News Featured Image" 
                             class="img-fluid rounded" 
                             style="max-width: 100%; max-height: 500px; object-fit: contain; background: #f0f0f0;"
                             onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                    </div>
                    <div class="text-center">
                        <a href="images.php?id=<?php echo $news_id; ?>&delete=1" 
                           class="btn btn-danger"
                           onclick="return confirm('Bạn có chắc chắn muốn xóa ảnh này?');">
                            <i class="fas fa-trash me-2"></i>Xóa Ảnh
                        </a>
                        <a href="edit.php?id=<?php echo $news_id; ?>" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-arrow-left me-2"></i>Quay Lại
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-image fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Chưa có ảnh đại diện</p>
                        <p class="text-muted small">Vui lòng upload ảnh ở form phía trên</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

