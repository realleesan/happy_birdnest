<?php
/**
 * Product Images Management
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get product info
try {
    $product_stmt = $db->prepare("SELECT product_id, product_name FROM products WHERE product_id = :id");
    $product_stmt->execute(['id' => $product_id]);
    $product = $product_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: index.php?error=not_found');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get Product Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle delete image
if (isset($_GET['delete']) && isset($_GET['image_id'])) {
    $image_id = (int)$_GET['image_id'];
    try {
        // Get image info before deleting
        $img_stmt = $db->prepare("SELECT image_url FROM product_images WHERE image_id = :id AND product_id = :product_id");
        $img_stmt->execute(['id' => $image_id, 'product_id' => $product_id]);
        $image = $img_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($image) {
            // Delete from database
            $delete_stmt = $db->prepare("DELETE FROM product_images WHERE image_id = :id AND product_id = :product_id");
            $delete_stmt->execute(['id' => $image_id, 'product_id' => $product_id]);
            
            // Delete file if exists
            $file_path = __DIR__ . '/../../' . $image['image_url'];
            if (file_exists($file_path) && strpos($image['image_url'], 'demo/') === false) {
                @unlink($file_path);
            }
            
            header('Location: images.php?id=' . $product_id . '&success=deleted');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Delete Image Error: " . $e->getMessage());
        header('Location: images.php?id=' . $product_id . '&error=delete_failed');
        exit;
    }
}

// Handle set primary image
if (isset($_GET['set_primary']) && isset($_GET['image_id'])) {
    $image_id = (int)$_GET['image_id'];
    try {
        $db->beginTransaction();
        
        // Remove primary from all images
        $db->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id")->execute(['product_id' => $product_id]);
        
        // Set new primary
        $primary_stmt = $db->prepare("UPDATE product_images SET is_primary = 1 WHERE image_id = :id AND product_id = :product_id");
        $primary_stmt->execute(['id' => $image_id, 'product_id' => $product_id]);
        
        $db->commit();
        header('Location: images.php?id=' . $product_id . '&success=primary_set');
        exit;
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Set Primary Image Error: " . $e->getMessage());
        header('Location: images.php?id=' . $product_id . '&error=primary_failed');
        exit;
    }
}

// Handle upload images
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['images'])) {
    $uploaded_count = 0;
    $errors = [];
    
    // Create upload directory if not exists
    $upload_dir = __DIR__ . '/../../uploads/products/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Allowed image types
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
            $file_name = $_FILES['images']['name'][$key];
            $file_type = $_FILES['images']['type'][$key];
            $file_size = $_FILES['images']['size'][$key];
            
            // Validate file type
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "File '{$file_name}' không đúng định dạng. Chỉ chấp nhận JPG, PNG, GIF, WEBP.";
                continue;
            }
            
            // Validate file size
            if ($file_size > $max_size) {
                $errors[] = "File '{$file_name}' quá lớn. Kích thước tối đa là 5MB.";
                continue;
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_filename = 'product_' . $product_id . '_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            $image_url = 'uploads/products/' . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($tmp_name, $upload_path)) {
                try {
                    // Get current max display_order
                    $order_stmt = $db->query("SELECT MAX(display_order) as max_order FROM product_images WHERE product_id = {$product_id}");
                    $max_order = $order_stmt->fetch(PDO::FETCH_ASSOC)['max_order'] ?? 0;
                    
                    // Check if this is the first image (set as primary)
                    $is_first = $db->query("SELECT COUNT(*) as count FROM product_images WHERE product_id = {$product_id}")->fetch(PDO::FETCH_ASSOC)['count'] == 0;
                    
                    // Insert into database
                    $insert_stmt = $db->prepare("INSERT INTO product_images (product_id, image_url, is_primary, display_order) VALUES (:product_id, :image_url, :is_primary, :display_order)");
                    $insert_stmt->execute([
                        'product_id' => $product_id,
                        'image_url' => $image_url,
                        'is_primary' => $is_first ? 1 : 0,
                        'display_order' => $max_order + 1
                    ]);
                    
                    $uploaded_count++;
                } catch (PDOException $e) {
                    error_log("Insert Image Error: " . $e->getMessage());
                    @unlink($upload_path); // Delete uploaded file if DB insert fails
                    $errors[] = "Không thể lưu thông tin ảnh '{$file_name}' vào database.";
                }
            } else {
                $errors[] = "Không thể upload file '{$file_name}'.";
            }
        } else {
            $errors[] = "Lỗi khi upload file '{$file_name}'.";
        }
    }
    
    if ($uploaded_count > 0) {
        $success_message = "Đã upload thành công {$uploaded_count} ảnh.";
    }
    
    if (!empty($errors)) {
        $error_message = implode('<br>', $errors);
    }
}

// Handle update display order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    try {
        $orders = $_POST['order'] ?? [];
        $db->beginTransaction();
        
        foreach ($orders as $image_id => $order) {
            $update_stmt = $db->prepare("UPDATE product_images SET display_order = :order WHERE image_id = :id AND product_id = :product_id");
            $update_stmt->execute([
                'order' => (int)$order,
                'id' => (int)$image_id,
                'product_id' => $product_id
            ]);
        }
        
        $db->commit();
        $success_message = 'Đã cập nhật thứ tự ảnh thành công!';
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Update Order Error: " . $e->getMessage());
        $error_message = 'Không thể cập nhật thứ tự ảnh.';
    }
}

// Success/Error messages from GET
if (isset($_GET['success'])) {
    $messages = [
        'deleted' => 'Đã xóa ảnh thành công!',
        'primary_set' => 'Đã đặt làm ảnh chính!',
        'order_updated' => 'Đã cập nhật thứ tự ảnh!'
    ];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = [
        'delete_failed' => 'Không thể xóa ảnh. Vui lòng thử lại.',
        'primary_failed' => 'Không thể đặt ảnh chính. Vui lòng thử lại.',
        'upload_failed' => 'Không thể upload ảnh. Vui lòng thử lại.'
    ];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

// Get all images for this product
try {
    $images_stmt = $db->prepare("SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, display_order ASC, created_at ASC");
    $images_stmt->execute(['id' => $product_id]);
    $images = $images_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log image URLs
    // foreach ($images as $img) {
    //     error_log("Image URL for product {$product_id}: " . $img['image_url']);
    // }
} catch (PDOException $e) {
    error_log("Get Images Error: " . $e->getMessage());
    $images = [];
}

// Set page title and breadcrumbs
$page_title = 'Quản Lý Hình Ảnh - ' . htmlspecialchars($product['product_name']);
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Sản Phẩm'],
    ['url' => 'edit.php?id=' . $product_id, 'label' => 'Sửa Sản Phẩm'],
    ['url' => 'images.php?id=' . $product_id, 'label' => 'Quản Lý Ảnh']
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
        <p class="text-muted mb-0">Sản phẩm: <strong><?php echo htmlspecialchars($product['product_name']); ?></strong></p>
    </div>
    <div>
        <a href="edit.php?id=<?php echo $product_id; ?>" class="btn btn-outline-secondary">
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
                       name="images[]" 
                       id="imageInput"
                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                       multiple
                       required>
                <small class="text-muted">Có thể chọn nhiều ảnh cùng lúc. Định dạng: JPG, PNG, GIF, WEBP. Kích thước tối đa: 5MB/ảnh</small>
            </div>
            <button type="submit" class="btn btn-gold">
                <i class="fas fa-upload me-2"></i>Upload Ảnh
            </button>
        </form>
    </div>
</div>

<!-- Images List -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0 font-crimson fw-semibold">
            <i class="fas fa-images me-2"></i>Danh Sách Ảnh (<?php echo count($images); ?>)
        </h5>
    </div>
    <div class="card-body">
        <?php if (count($images) > 0): ?>
            <form method="POST" action="" id="orderForm">
                <input type="hidden" name="update_order" value="1">
                <div class="row g-3" id="imagesContainer">
                    <?php foreach ($images as $index => $image): ?>
                        <div class="col-md-3 col-sm-4 col-6" data-image-id="<?php echo $image['image_id']; ?>">
                            <div class="card border position-relative">
                                <div class="position-relative" style="height: 200px; overflow: hidden;">
                                    <?php 
                                    // Fix image URL - ensure it's a valid path
                                    $img_url = $image['image_url'];
                                    
                                    // Check if file exists
                                    $file_exists = false;
                                    $full_path = '';
                                    
                                    // Try different path combinations
                                    $possible_paths = [
                                        __DIR__ . '/../../' . $img_url,
                                        __DIR__ . '/../../' . ltrim($img_url, '/'),
                                        $_SERVER['DOCUMENT_ROOT'] . '/Happy_BirdNest/' . ltrim($img_url, '/'),
                                        $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($img_url, '/')
                                    ];
                                    
                                    foreach ($possible_paths as $path) {
                                        if (file_exists($path)) {
                                            $file_exists = true;
                                            $full_path = $path;
                                            break;
                                        }
                                    }
                                    
                                    // Fix URL for display
                                    if (preg_match('/^https?:\/\//', $img_url)) {
                                        // Full URL, use as is
                                    } elseif (strpos($img_url, '/') === 0) {
                                        // Already absolute path
                                    } else {
                                        $img_url = '/' . ltrim($img_url, '/');
                                    }
                                    
                                    // For localhost, might need full path
                                    if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                        // Check if we need to add Happy_BirdNest to path
                                        if (strpos($img_url, '/Happy_BirdNest/') === false && strpos($img_url, '/uploads/') !== false) {
                                            $img_url = '/Happy_BirdNest' . $img_url;
                                        }
                                    }
                                    ?>
                                    <!-- Debug: Original: <?php echo htmlspecialchars($image['image_url']); ?> | Fixed: <?php echo htmlspecialchars($img_url); ?> | Exists: <?php echo $file_exists ? 'Yes' : 'No'; ?> -->
                                    <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                         alt="Product Image" 
                                         class="w-100 h-100" 
                                         style="object-fit: cover; background: #f0f0f0;"
                                         onerror="console.error('Failed to load image: <?php echo htmlspecialchars($img_url); ?>'); this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                                    <?php if ($image['is_primary']): ?>
                                        <span class="badge bg-success position-absolute top-0 start-0 m-2">
                                            <i class="fas fa-star me-1"></i>Ảnh chính
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body p-2">
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Thứ tự:</label>
                                        <input type="number" 
                                               class="form-control form-control-sm" 
                                               name="order[<?php echo $image['image_id']; ?>]" 
                                               value="<?php echo $image['display_order']; ?>"
                                               min="0">
                                    </div>
                                    <div class="btn-group w-100" role="group">
                                        <?php if (!$image['is_primary']): ?>
                                            <a href="?set_primary=1&image_id=<?php echo $image['image_id']; ?>&id=<?php echo $product_id; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="Đặt làm ảnh chính">
                                                <i class="fas fa-star"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=1&image_id=<?php echo $image['image_id']; ?>&id=<?php echo $product_id; ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           title="Xóa"
                                           onclick="return confirm('Bạn có chắc chắn muốn xóa ảnh này?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="mt-4">
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-save me-2"></i>Cập Nhật Thứ Tự
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-image fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Chưa có ảnh nào</h5>
                <p class="text-muted">Hãy upload ảnh đầu tiên cho sản phẩm này.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<style>
.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}
</style>

