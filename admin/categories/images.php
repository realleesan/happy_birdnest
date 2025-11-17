<?php
/**
 * Category Image Management
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get category ID
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($category_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get category info
try {
    $category_stmt = $db->prepare("SELECT category_id, category_name FROM categories WHERE category_id = :id");
    $category_stmt->execute(['id' => $category_id]);
    $category = $category_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$category) {
        header('Location: index.php?error=not_found');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get Category Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle delete image
if (isset($_GET['delete']) && $_GET['delete'] == 1) {
    try {
        // Get current image URL before deleting
        $current_stmt = $db->prepare("SELECT image_url FROM categories WHERE category_id = :id");
        $current_stmt->execute(['id' => $category_id]);
        $current = $current_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($current && !empty($current['image_url'])) {
            // Delete from database
            $delete_stmt = $db->prepare("UPDATE categories SET image_url = NULL WHERE category_id = :id");
            $delete_stmt->execute(['id' => $category_id]);
            
            // Delete file if exists
            $file_path = __DIR__ . '/../../' . $current['image_url'];
            if (file_exists($file_path) && strpos($current['image_url'], 'demo/') === false) {
                @unlink($file_path);
            }
            
            header('Location: images.php?id=' . $category_id . '&success=deleted');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Delete Image Error: " . $e->getMessage());
        header('Location: images.php?id=' . $category_id . '&error=delete_failed');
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
            $upload_dir = __DIR__ . '/../../uploads/categories/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_filename = 'category_' . $category_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            $image_url = 'uploads/categories/' . $new_filename;
            
            // Delete old image if exists
            $old_stmt = $db->prepare("SELECT image_url FROM categories WHERE category_id = :id");
            $old_stmt->execute(['id' => $category_id]);
            $old_image = $old_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($old_image && !empty($old_image['image_url'])) {
                $old_file_path = __DIR__ . '/../../' . $old_image['image_url'];
                if (file_exists($old_file_path) && strpos($old_image['image_url'], 'demo/') === false) {
                    @unlink($old_file_path);
                }
            }
            
            // Move uploaded file
            if (move_uploaded_file($tmp_name, $upload_path)) {
                try {
                    // Update database
                    $update_stmt = $db->prepare("UPDATE categories SET image_url = :image_url WHERE category_id = :category_id");
                    $update_stmt->execute([
                        'image_url' => $image_url,
                        'category_id' => $category_id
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
    $image_stmt = $db->prepare("SELECT image_url FROM categories WHERE category_id = :id");
    $image_stmt->execute(['id' => $category_id]);
    $current_image = $image_stmt->fetch(PDO::FETCH_ASSOC);
    $image_url = $current_image['image_url'] ?? null;
} catch (PDOException $e) {
    error_log("Get Image Error: " . $e->getMessage());
    $image_url = null;
}

// Set page title and breadcrumbs
$page_title = 'Quản Lý Hình Ảnh - ' . htmlspecialchars($category['category_name']);
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Danh Mục'],
    ['url' => 'edit.php?id=' . $category_id, 'label' => 'Sửa Danh Mục'],
    ['url' => 'images.php?id=' . $category_id, 'label' => 'Quản Lý Ảnh']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';
?>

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

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Quản Lý Hình Ảnh</h2>
        <p class="text-muted mb-0">Danh mục: <strong><?php echo htmlspecialchars($category['category_name']); ?></strong></p>
    </div>
    <div>
        <a href="edit.php?id=<?php echo $category_id; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Quay Lại
        </a>
    </div>
</div>

<!-- Upload Form -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0 font-crimson fw-semibold">
            <i class="fas fa-upload me-2"></i>Upload Ảnh Mới
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
            <div class="mb-3">
                <label class="form-label fw-semibold">Chọn Ảnh</label>
                <input type="file" 
                       class="form-control" 
                       name="image" 
                       id="imageInput"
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
            <i class="fas fa-image me-2"></i>Ảnh Hiện Tại
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($image_url)): ?>
            <?php 
            // Fix image URL for display
            $display_url = $image_url;
            if (preg_match('/^https?:\/\//', $display_url)) {
                // Full URL, use as is
            } elseif (strpos($display_url, '/') === 0) {
                // Already absolute path
            } else {
                $display_url = '/' . ltrim($display_url, '/');
            }
            
            // For localhost, might need full path
            if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                if (strpos($display_url, '/Happy_BirdNest/') === false && strpos($display_url, '/uploads/') !== false) {
                    $display_url = '/Happy_BirdNest' . $display_url;
                }
            }
            ?>
            <div class="text-center">
                <div class="mb-3" style="max-width: 500px; margin: 0 auto;">
                    <img src="<?php echo htmlspecialchars($display_url); ?>" 
                         alt="Category Image" 
                         class="img-fluid rounded shadow-sm"
                         style="max-height: 400px; object-fit: contain; background: #f8f9fa;"
                         onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                </div>
                <div>
                    <a href="?delete=1&id=<?php echo $category_id; ?>" 
                       class="btn btn-outline-danger"
                       onclick="return confirm('Bạn có chắc chắn muốn xóa ảnh này?');">
                        <i class="fas fa-trash me-2"></i>Xóa Ảnh
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-image fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Chưa có ảnh</h5>
                <p class="text-muted">Hãy upload ảnh đầu tiên cho danh mục này.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

