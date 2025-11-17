<?php
/**
 * Edit Category
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Sửa Danh Mục';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Danh Mục'],
    ['url' => 'edit.php', 'label' => 'Sửa']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get category ID
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($category_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get category
try {
    $stmt = $db->prepare("SELECT * FROM categories WHERE category_id = :id");
    $stmt->execute(['id' => $category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$category) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
    // Get parent categories (exclude current category and its children)
    $parent_categories = $db->query("SELECT category_id, category_name, parent_id FROM categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Build category tree for display (exclude current category)
    function buildCategoryTree($categories, $parent_id = null, $level = 0, $exclude_id = null) {
        $result = [];
        foreach ($categories as $category) {
            if ($category['category_id'] == $exclude_id) continue;
            if ($category['parent_id'] == $parent_id) {
                $category['level'] = $level;
                $result[] = $category;
                $children = buildCategoryTree($categories, $category['category_id'], $level + 1, $exclude_id);
                $result = array_merge($result, $children);
            }
        }
        return $result;
    }
    
    $category_tree = buildCategoryTree($parent_categories, null, 0, $category_id);
    
} catch (PDOException $e) {
    error_log("Edit Category Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'category_name' => trim($_POST['category_name'] ?? ''),
        'category_slug' => trim($_POST['category_slug'] ?? ''),
        'parent_id' => !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null,
        'description' => trim($_POST['description'] ?? ''),
        'display_order' => (int)($_POST['display_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Validation
    $errors = [];
    
    if (empty($form_data['category_name'])) {
        $errors[] = 'Vui lòng nhập tên danh mục.';
    }
    
    // Generate slug if empty
    if (empty($form_data['category_slug'])) {
        $form_data['category_slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['category_name'])));
    }
    
    // Check if slug exists (excluding current category)
    if (!empty($form_data['category_slug'])) {
        $check_stmt = $db->prepare("SELECT category_id FROM categories WHERE category_slug = :slug AND category_id != :id");
        $check_stmt->execute(['slug' => $form_data['category_slug'], 'id' => $category_id]);
        if ($check_stmt->fetch()) {
            $errors[] = 'Slug này đã tồn tại. Vui lòng chọn slug khác.';
        }
    }
    
    // Prevent setting itself as parent
    if ($form_data['parent_id'] == $category_id) {
        $errors[] = 'Danh mục không thể là danh mục cha của chính nó.';
    }
    
    if (empty($errors)) {
        try {
            $update_query = "UPDATE categories SET
                category_name = :category_name,
                category_slug = :category_slug,
                parent_id = :parent_id,
                description = :description,
                display_order = :display_order,
                is_active = :is_active,
                updated_at = NOW()
            WHERE category_id = :category_id";
            
            $stmt = $db->prepare($update_query);
            $stmt->execute([
                ':category_name' => $form_data['category_name'],
                ':category_slug' => $form_data['category_slug'],
                ':parent_id' => $form_data['parent_id'],
                ':description' => $form_data['description'] ?: null,
                ':display_order' => $form_data['display_order'],
                ':is_active' => $form_data['is_active'],
                ':category_id' => $category_id
            ]);
            
            $success_message = 'Đã cập nhật danh mục thành công!';
            $category = array_merge($category, $form_data);
            
        } catch (PDOException $e) {
            error_log("Update Category Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi cập nhật danh mục. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
        $category = array_merge($category, $form_data);
    }
}

// Get category statistics
try {
    $stats_stmt = $db->prepare("
        SELECT 
            (SELECT COUNT(*) FROM products WHERE category_id = :id) as product_count,
            (SELECT COUNT(*) FROM categories WHERE parent_id = :id) as subcategory_count
    ");
    $stats_stmt->execute(['id' => $category_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['product_count' => 0, 'subcategory_count' => 0];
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
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="categoryForm">
    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Cơ Bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Danh Mục <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="category_name" 
                               required
                               value="<?php echo htmlspecialchars($category['category_name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="category_slug" 
                               value="<?php echo htmlspecialchars($category['category_slug']); ?>">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tên danh mục</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục Cha</label>
                        <select name="parent_id" class="form-select">
                            <option value="">Không có (Danh mục gốc)</option>
                            <?php foreach ($category_tree as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>"
                                        <?php echo ($category['parent_id'] ?? null) == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo str_repeat('— ', $cat['level']); ?><?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Chọn danh mục cha nếu muốn tạo danh mục con</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả</label>
                        <textarea name="description" 
                                  class="form-control" 
                                  rows="4"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Image -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 font-crimson fw-semibold">Hình Ảnh Danh Mục</h5>
                    <a href="images.php?id=<?php echo $category_id; ?>" class="btn btn-sm btn-gold">
                        <i class="fas fa-images me-1"></i>Quản Lý Ảnh
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($category['image_url'])): ?>
                        <?php 
                        // Fix image URL for display
                        $img_url = $category['image_url'];
                        if (preg_match('/^https?:\/\//', $img_url)) {
                            // Full URL, use as is
                        } elseif (strpos($img_url, '/') === 0) {
                            // Already absolute path
                        } else {
                            $img_url = '/' . ltrim($img_url, '/');
                        }
                        
                        // For localhost, might need full path
                        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                            if (strpos($img_url, '/Happy_BirdNest/') === false && strpos($img_url, '/uploads/') !== false) {
                                $img_url = '/Happy_BirdNest' . $img_url;
                            }
                        }
                        ?>
                        <div class="text-center">
                            <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                 alt="Category Image" 
                                 class="img-thumbnail" 
                                 style="max-width: 300px; max-height: 300px; object-fit: contain;"
                                 onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-image fa-2x mb-2"></i>
                            <p class="mb-0">Chưa có hình ảnh</p>
                            <a href="images.php?id=<?php echo $category_id; ?>" class="btn btn-sm btn-gold mt-2">
                                Thêm Ảnh
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Publish -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Xuất Bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   name="is_active" 
                                   id="is_active"
                                   <?php echo $category['is_active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Kích hoạt danh mục
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thứ Tự Hiển Thị</label>
                        <input type="number" 
                               class="form-control" 
                               name="display_order" 
                               min="0"
                               value="<?php echo $category['display_order']; ?>">
                        <small class="text-muted">Số nhỏ hơn sẽ hiển thị trước</small>
                    </div>
                </div>
            </div>
            
            <!-- Category Stats -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thống Kê</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted">Sản phẩm:</small>
                        <div class="fw-semibold"><?php echo number_format($stats['product_count']); ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Danh mục con:</small>
                        <div class="fw-semibold"><?php echo number_format($stats['subcategory_count']); ?></div>
                    </div>
                    <div>
                        <small class="text-muted">Ngày tạo:</small>
                        <div class="fw-semibold"><?php echo date('d/m/Y H:i', strtotime($category['created_at'])); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Cập Nhật
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mb-2">
                        <i class="fas fa-arrow-left me-2"></i>Quay Lại
                    </a>
                    <a href="?delete=1&id=<?php echo $category_id; ?>" 
                       class="btn btn-outline-danger w-100"
                       onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này? Hành động này không thể hoàn tác!');">
                        <i class="fas fa-trash me-2"></i>Xóa Danh Mục
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

