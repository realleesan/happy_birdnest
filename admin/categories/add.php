<?php
/**
 * Add Category
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

$success_message = '';
$error_message = '';
$form_data = [
    'category_name' => '',
    'category_slug' => '',
    'parent_id' => '',
    'description' => '',
    'display_order' => 0,
    'is_active' => 1
];

// Handle form submission (before header output)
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
    
    // Check if slug exists
    if (!empty($form_data['category_slug'])) {
        $check_stmt = $db->prepare("SELECT category_id FROM categories WHERE category_slug = :slug");
        $check_stmt->execute(['slug' => $form_data['category_slug']]);
        if ($check_stmt->fetch()) {
            $errors[] = 'Slug này đã tồn tại. Vui lòng chọn slug khác.';
        }
    }
    
    if (empty($errors)) {
        try {
            $insert_query = "INSERT INTO categories (
                category_name, category_slug, parent_id, description, display_order, is_active
            ) VALUES (
                :category_name, :category_slug, :parent_id, :description, :display_order, :is_active
            )";
            
            $stmt = $db->prepare($insert_query);
            $stmt->execute([
                ':category_name' => $form_data['category_name'],
                ':category_slug' => $form_data['category_slug'],
                ':parent_id' => $form_data['parent_id'],
                ':description' => $form_data['description'] ?: null,
                ':display_order' => $form_data['display_order'],
                ':is_active' => $form_data['is_active']
            ]);
            
            $category_id = $db->lastInsertId();
            
            header('Location: index.php?success=created');
            exit;
            
        } catch (PDOException $e) {
            error_log("Add Category Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi thêm danh mục. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Get parent categories for dropdown
$parent_categories = $db->query("SELECT category_id, category_name, parent_id FROM categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);

// Build category tree for display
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

$category_tree = buildCategoryTree($parent_categories);

// Set page title and breadcrumbs
$page_title = 'Thêm Danh Mục Mới';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Danh Mục'],
    ['url' => 'add.php', 'label' => 'Thêm Mới']
];

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';
?>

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
                               value="<?php echo htmlspecialchars($form_data['category_name']); ?>"
                               placeholder="VD: Yến Sào Tinh Chế">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="category_slug" 
                               value="<?php echo htmlspecialchars($form_data['category_slug']); ?>"
                               placeholder="yen-sao-tinh-che">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tên danh mục</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục Cha</label>
                        <select name="parent_id" class="form-select">
                            <option value="">Không có (Danh mục gốc)</option>
                            <?php foreach ($category_tree as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>"
                                        <?php echo $form_data['parent_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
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
                                  rows="4"><?php echo htmlspecialchars($form_data['description']); ?></textarea>
                    </div>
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
                                   <?php echo $form_data['is_active'] ? 'checked' : ''; ?>>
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
                               value="<?php echo $form_data['display_order']; ?>">
                        <small class="text-muted">Số nhỏ hơn sẽ hiển thị trước</small>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Lưu Danh Mục
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Hủy
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

