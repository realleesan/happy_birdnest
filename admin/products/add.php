<?php
/**
 * Add Product
 * Happy Bird's Nest - Admin Panel
 */

// Include config and auth first (before any output)
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

$success_message = '';
$error_message = '';
$form_data = [
    'categories' => [],
    'product_name' => '',
    'product_slug' => '',
    'sku' => '',
    'description' => '',
    'short_description' => '',
    'price' => '',
    'original_price' => '',
    'stock_quantity' => '',
    'weight' => '',
    'origin' => 'Khánh Hòa, Việt Nam',
    'storage_instructions' => '',
    'expiry_months' => '24',
    'featured' => 0,
    'badge' => '',
    'is_active' => 1,
    'tags' => []
];

// Handle form submission (must be before header output)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'categories' => isset($_POST['categories']) && is_array($_POST['categories']) ? array_map('intval', $_POST['categories']) : [],
        'product_name' => trim($_POST['product_name'] ?? ''),
        'product_slug' => trim($_POST['product_slug'] ?? ''),
        'sku' => trim($_POST['sku'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'short_description' => trim($_POST['short_description'] ?? ''),
        'price' => (float)($_POST['price'] ?? 0),
        'original_price' => !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null,
        'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
        'weight' => !empty($_POST['weight']) ? (float)$_POST['weight'] : null,
        'origin' => trim($_POST['origin'] ?? 'Khánh Hòa, Việt Nam'),
        'storage_instructions' => trim($_POST['storage_instructions'] ?? ''),
        'expiry_months' => (int)($_POST['expiry_months'] ?? 24),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'badge' => trim($_POST['badge'] ?? ''),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'tags' => isset($_POST['tags']) && is_array($_POST['tags']) ? array_map('intval', $_POST['tags']) : []
    ];
    
    // Validation
    $errors = [];
    
    if (empty($form_data['product_name'])) {
        $errors[] = 'Vui lòng nhập tên sản phẩm.';
    }
    
    if (empty($form_data['categories'])) {
        $errors[] = 'Vui lòng chọn ít nhất một danh mục.';
    }
    
    if ($form_data['price'] <= 0) {
        $errors[] = 'Vui lòng nhập giá sản phẩm hợp lệ.';
    }
    
    // Generate slug if empty
    if (empty($form_data['product_slug'])) {
        $form_data['product_slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['product_name'])));
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Get primary category (first selected category)
            $primary_category_id = $form_data['categories'][0];
            
            // Insert product (keep category_id for backward compatibility - use first category as primary)
            $insert_query = "INSERT INTO products (
                category_id, product_name, product_slug, sku, description, short_description,
                price, original_price, stock_quantity, weight, origin, storage_instructions,
                expiry_months, featured, badge, is_active
            ) VALUES (
                :category_id, :product_name, :product_slug, :sku, :description, :short_description,
                :price, :original_price, :stock_quantity, :weight, :origin, :storage_instructions,
                :expiry_months, :featured, :badge, :is_active
            )";
            
            $stmt = $db->prepare($insert_query);
            $stmt->execute([
                ':category_id' => $primary_category_id,
                ':product_name' => $form_data['product_name'],
                ':product_slug' => $form_data['product_slug'],
                ':sku' => $form_data['sku'] ?: null,
                ':description' => $form_data['description'] ?: null,
                ':short_description' => $form_data['short_description'] ?: null,
                ':price' => $form_data['price'],
                ':original_price' => $form_data['original_price'],
                ':stock_quantity' => $form_data['stock_quantity'],
                ':weight' => $form_data['weight'],
                ':origin' => $form_data['origin'],
                ':storage_instructions' => $form_data['storage_instructions'] ?: null,
                ':expiry_months' => $form_data['expiry_months'],
                ':featured' => $form_data['featured'],
                ':badge' => $form_data['badge'] ?: null,
                ':is_active' => $form_data['is_active']
            ]);
            
            $product_id = $db->lastInsertId();
            
            // Insert product categories
            if (!empty($form_data['categories'])) {
                $category_stmt = $db->prepare("INSERT INTO product_category_relations (product_id, category_id, is_primary) VALUES (:product_id, :category_id, :is_primary)");
                foreach ($form_data['categories'] as $index => $category_id) {
                    if ($category_id > 0) {
                        $category_stmt->execute([
                            'product_id' => $product_id,
                            'category_id' => $category_id,
                            'is_primary' => $index === 0 ? 1 : 0 // First category is primary
                        ]);
                    }
                }
            }
            
            // Insert product tags
            if (!empty($form_data['tags'])) {
                $tag_stmt = $db->prepare("INSERT INTO product_tag_relations (product_id, tag_id) VALUES (:product_id, :tag_id)");
                foreach ($form_data['tags'] as $tag_id) {
                    if ($tag_id > 0) {
                        $tag_stmt->execute(['product_id' => $product_id, 'tag_id' => $tag_id]);
                    }
                }
            }
            
            $db->commit();
            
            // Redirect before any output
            header('Location: edit.php?id=' . $product_id . '&success=created');
            exit;
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Add Product Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi thêm sản phẩm. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Set page title and breadcrumbs (after form processing)
$page_title = 'Thêm Sản Phẩm Mới';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Sản Phẩm'],
    ['url' => 'add.php', 'label' => 'Thêm Mới']
];

// Get categories
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);

// Get all tags
$tags = $db->query("SELECT * FROM product_tags ORDER BY tag_name")->fetchAll(PDO::FETCH_ASSOC);

// Include header after all processing is done
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="productForm" novalidate>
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
                        <label class="form-label fw-semibold">Tên Sản Phẩm <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="product_name" 
                               required
                               value="<?php echo htmlspecialchars($form_data['product_name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="product_slug" 
                               value="<?php echo htmlspecialchars($form_data['product_slug']); ?>">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tên sản phẩm</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">SKU</label>
                            <input type="text" 
                                   class="form-control" 
                                   name="sku" 
                                   value="<?php echo htmlspecialchars($form_data['sku']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Danh Mục <span class="text-danger">*</span></label>
                            <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <?php if (count($categories) > 0): ?>
                                    <?php foreach ($categories as $category): ?>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input category-checkbox" 
                                                   type="checkbox" 
                                                   name="categories[]" 
                                                   value="<?php echo $category['category_id']; ?>"
                                                   id="category_<?php echo $category['category_id']; ?>"
                                                   <?php echo in_array($category['category_id'], $form_data['categories'] ?? []) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="category_<?php echo $category['category_id']; ?>">
                                                <?php echo htmlspecialchars($category['category_name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted mb-0 small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Chưa có danh mục nào. <a href="../categories/index.php" target="_blank">Tạo danh mục mới</a>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">Chọn ít nhất một danh mục cho sản phẩm</small>
                            <div class="invalid-feedback" id="categories-error" style="display: none;">
                                Vui lòng chọn ít nhất một danh mục.
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Ngắn</label>
                        <textarea name="short_description" 
                                  class="form-control" 
                                  rows="3"><?php echo htmlspecialchars($form_data['short_description']); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Chi Tiết</label>
                        <textarea name="description" 
                                  class="form-control" 
                                  rows="8"><?php echo htmlspecialchars($form_data['description']); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tags</label>
                        <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                            <?php if (count($tags) > 0): ?>
                                <?php foreach ($tags as $tag): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               name="tags[]" 
                                               value="<?php echo $tag['tag_id']; ?>"
                                               id="tag_<?php echo $tag['tag_id']; ?>"
                                               <?php echo in_array($tag['tag_id'], $form_data['tags'] ?? []) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="tag_<?php echo $tag['tag_id']; ?>">
                                            <?php echo htmlspecialchars($tag['tag_name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted mb-0 small">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Chưa có tag nào. <a href="tags.php" target="_blank">Tạo tag mới</a>
                                </p>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">Chọn các tag liên quan đến sản phẩm</small>
                    </div>
                </div>
            </div>
            
            <!-- Pricing -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Giá & Tồn Kho</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Giá Bán <span class="text-danger">*</span></label>
                            <input type="number" 
                                   class="form-control" 
                                   name="price" 
                                   required
                                   step="0.01"
                                   min="0"
                                   value="<?php echo $form_data['price']; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Giá Gốc</label>
                            <input type="number" 
                                   class="form-control" 
                                   name="original_price" 
                                   step="0.01"
                                   min="0"
                                   value="<?php echo $form_data['original_price']; ?>">
                            <small class="text-muted">Để hiển thị giá giảm</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Số Lượng Tồn Kho</label>
                            <input type="number" 
                                   class="form-control" 
                                   name="stock_quantity" 
                                   min="0"
                                   value="<?php echo $form_data['stock_quantity']; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Khối Lượng (gram)</label>
                            <input type="number" 
                                   class="form-control" 
                                   name="weight" 
                                   step="0.01"
                                   min="0"
                                   value="<?php echo $form_data['weight']; ?>">
                        </div>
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
                                Kích hoạt sản phẩm
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   name="featured" 
                                   id="featured"
                                   <?php echo $form_data['featured'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featured">
                                Sản phẩm nổi bật
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Additional Info -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Bổ Sung</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Badge</label>
                        <input type="text" 
                               class="form-control" 
                               name="badge" 
                               placeholder="VD: Bán Chạy, Mới, v.v."
                               value="<?php echo htmlspecialchars($form_data['badge']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Xuất Xứ</label>
                        <input type="text" 
                               class="form-control" 
                               name="origin" 
                               value="<?php echo htmlspecialchars($form_data['origin']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hướng Dẫn Bảo Quản</label>
                        <textarea name="storage_instructions" 
                                  class="form-control" 
                                  rows="3"><?php echo htmlspecialchars($form_data['storage_instructions']); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hạn Sử Dụng (tháng)</label>
                        <input type="number" 
                               class="form-control" 
                               name="expiry_months" 
                               min="1"
                               value="<?php echo $form_data['expiry_months']; ?>">
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Lưu Sản Phẩm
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

<script>
// Validate categories before form submit
document.getElementById('productForm').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.category-checkbox');
    const checked = Array.from(checkboxes).some(cb => cb.checked);
    
    if (!checked) {
        e.preventDefault();
        e.stopPropagation();
        
        // Show error message
        const errorDiv = document.getElementById('categories-error');
        errorDiv.style.display = 'block';
        errorDiv.classList.add('d-block');
        
        // Highlight the category container
        const categoryContainer = checkboxes[0].closest('.border.rounded');
        if (categoryContainer) {
            categoryContainer.style.borderColor = '#dc3545';
        }
        
        // Scroll to error
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        
        return false;
    }
    
    // Hide error if validation passes
    const errorDiv = document.getElementById('categories-error');
    errorDiv.style.display = 'none';
    const categoryContainer = checkboxes[0].closest('.border.rounded');
    if (categoryContainer) {
        categoryContainer.style.borderColor = '';
    }
});

// Remove error when user checks a category
document.querySelectorAll('.category-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.category-checkbox');
        const checked = Array.from(checkboxes).some(cb => cb.checked);
        
        if (checked) {
            const errorDiv = document.getElementById('categories-error');
            errorDiv.style.display = 'none';
            const categoryContainer = checkbox.closest('.border.rounded');
            if (categoryContainer) {
                categoryContainer.style.borderColor = '';
            }
        }
    });
});
</script>

