<?php
/**
 * Edit Product
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Sửa Sản Phẩm';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Sản Phẩm'],
    ['url' => 'edit.php', 'label' => 'Sửa']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get product
try {
    $stmt = $db->prepare("SELECT * FROM products WHERE product_id = :id");
    $stmt->execute(['id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
    // Get categories
    $categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get product images
    $images = $db->prepare("SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, display_order");
    $images->execute(['id' => $product_id]);
    $product_images = $images->fetchAll(PDO::FETCH_ASSOC);
    
    // Get product tags
    $tag_stmt = $db->prepare("SELECT tag_id FROM product_tag_relations WHERE product_id = :id");
    $tag_stmt->execute(['id' => $product_id]);
    $product_tags = $tag_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get product categories
    $category_stmt = $db->prepare("SELECT category_id FROM product_category_relations WHERE product_id = :id");
    $category_stmt->execute(['id' => $product_id]);
    $product_categories = $category_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // If no categories in relations table, use the old category_id from products table
    if (empty($product_categories) && !empty($product['category_id'])) {
        $product_categories = [$product['category_id']];
    }
    
} catch (PDOException $e) {
    error_log("Edit Product Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $success_message = 'Đã tạo sản phẩm thành công! Bây giờ bạn có thể thêm ảnh.';
}

// Handle form submission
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
            // Get primary category (first selected category)
            $primary_category_id = $form_data['categories'][0];
            
            $update_query = "UPDATE products SET
                category_id = :category_id,
                product_name = :product_name,
                product_slug = :product_slug,
                sku = :sku,
                description = :description,
                short_description = :short_description,
                price = :price,
                original_price = :original_price,
                stock_quantity = :stock_quantity,
                weight = :weight,
                origin = :origin,
                storage_instructions = :storage_instructions,
                expiry_months = :expiry_months,
                featured = :featured,
                badge = :badge,
                is_active = :is_active,
                updated_at = NOW()
            WHERE product_id = :product_id";
            
            $stmt = $db->prepare($update_query);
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
                ':is_active' => $form_data['is_active'],
                ':product_id' => $product_id
            ]);
            
            // Update product categories
            // Delete existing categories
            $db->prepare("DELETE FROM product_category_relations WHERE product_id = :id")->execute(['id' => $product_id]);
            
            // Insert new categories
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
            
            // Update product tags
            // Delete existing tags
            $db->prepare("DELETE FROM product_tag_relations WHERE product_id = :id")->execute(['id' => $product_id]);
            
            // Insert new tags
            if (!empty($form_data['tags'])) {
                $tag_stmt = $db->prepare("INSERT INTO product_tag_relations (product_id, tag_id) VALUES (:product_id, :tag_id)");
                foreach ($form_data['tags'] as $tag_id) {
                    if ($tag_id > 0) {
                        $tag_stmt->execute(['product_id' => $product_id, 'tag_id' => $tag_id]);
                    }
                }
            }
            
            $success_message = 'Đã cập nhật sản phẩm thành công!';
            $product = array_merge($product, $form_data);
            $product_tags = $form_data['tags']; // Update tags array
            $product_categories = $form_data['categories']; // Update categories array
            
        } catch (PDOException $e) {
            error_log("Update Product Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi cập nhật sản phẩm. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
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
                               value="<?php echo htmlspecialchars($product['product_name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="product_slug" 
                               value="<?php echo htmlspecialchars($product['product_slug']); ?>">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tên sản phẩm</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">SKU</label>
                            <input type="text" 
                                   class="form-control" 
                                   name="sku" 
                                   value="<?php echo htmlspecialchars($product['sku'] ?? ''); ?>">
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
                                                   <?php echo in_array($category['category_id'], $product_categories ?? []) ? 'checked' : ''; ?>>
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
                                  rows="3"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Chi Tiết</label>
                        <textarea name="description" 
                                  class="form-control" 
                                  rows="8"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tags</label>
                        <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                            <?php 
                            // Get all tags
                            $all_tags = $db->query("SELECT * FROM product_tags ORDER BY tag_name")->fetchAll(PDO::FETCH_ASSOC);
                            if (count($all_tags) > 0): 
                            ?>
                                <?php foreach ($all_tags as $tag): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               name="tags[]" 
                                               value="<?php echo $tag['tag_id']; ?>"
                                               id="tag_<?php echo $tag['tag_id']; ?>"
                                               <?php echo in_array($tag['tag_id'], $product_tags ?? []) ? 'checked' : ''; ?>>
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
                                   value="<?php echo $product['price']; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Giá Gốc</label>
                            <input type="number" 
                                   class="form-control" 
                                   name="original_price" 
                                   step="0.01"
                                   min="0"
                                   value="<?php echo $product['original_price'] ?? ''; ?>">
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
                                   value="<?php echo $product['stock_quantity']; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Khối Lượng (gram)</label>
                            <input type="number" 
                                   class="form-control" 
                                   name="weight" 
                                   step="0.01"
                                   min="0"
                                   value="<?php echo $product['weight'] ?? ''; ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Product Images -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 font-crimson fw-semibold">Hình Ảnh Sản Phẩm</h5>
                    <a href="images.php?id=<?php echo $product_id; ?>" class="btn btn-sm btn-gold">
                        <i class="fas fa-images me-1"></i>Quản Lý Ảnh
                    </a>
                </div>
                <div class="card-body">
                    <?php if (count($product_images) > 0): ?>
                        <div class="row g-2">
                            <?php foreach ($product_images as $image): ?>
                                <div class="col-md-3">
                                    <div class="position-relative">
                                        <?php 
                                        // Fix image URL - same logic as images.php
                                        $img_url = $image['image_url'];
                                        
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
                                        <img src="<?php echo htmlspecialchars($img_url); ?>" 
                                             class="img-fluid rounded" 
                                             style="width: 100%; height: 150px; object-fit: cover; background: #f0f0f0;"
                                             onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                                        <?php if ($image['is_primary']): ?>
                                            <span class="badge bg-success position-absolute top-0 start-0 m-2">Ảnh chính</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-image fa-2x mb-2"></i>
                            <p class="mb-0">Chưa có hình ảnh</p>
                            <a href="images.php?id=<?php echo $product_id; ?>" class="btn btn-sm btn-gold mt-2">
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
                                   <?php echo $product['is_active'] ? 'checked' : ''; ?>>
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
                                   <?php echo $product['featured'] ? 'checked' : ''; ?>>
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
                               value="<?php echo htmlspecialchars($product['badge'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Xuất Xứ</label>
                        <input type="text" 
                               class="form-control" 
                               name="origin" 
                               value="<?php echo htmlspecialchars($product['origin'] ?? 'Khánh Hòa, Việt Nam'); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hướng Dẫn Bảo Quản</label>
                        <textarea name="storage_instructions" 
                                  class="form-control" 
                                  rows="3"><?php echo htmlspecialchars($product['storage_instructions'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hạn Sử Dụng (tháng)</label>
                        <input type="number" 
                               class="form-control" 
                               name="expiry_months" 
                               min="1"
                               value="<?php echo $product['expiry_months'] ?? 24; ?>">
                    </div>
                </div>
            </div>
            
            <!-- Product Stats -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thống Kê</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted">Lượt xem:</small>
                        <div class="fw-semibold"><?php echo number_format($product['view_count']); ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Đã bán:</small>
                        <div class="fw-semibold"><?php echo number_format($product['sold_count']); ?></div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Đánh giá trung bình:</small>
                        <div class="fw-semibold">
                            <?php 
                            $rating = $product['rating_average'] ?? 0;
                            for ($i = 1; $i <= 5; $i++): 
                                if ($i <= floor($rating)):
                                    echo '<i class="fas fa-star text-warning"></i>';
                                elseif ($i - 0.5 <= $rating):
                                    echo '<i class="fas fa-star-half-alt text-warning"></i>';
                                else:
                                    echo '<i class="far fa-star text-muted"></i>';
                                endif;
                            endfor;
                            ?>
                            <?php echo number_format($rating, 1); ?>
                        </div>
                    </div>
                    <div>
                        <small class="text-muted">Số đánh giá:</small>
                        <div class="fw-semibold"><?php echo number_format($product['review_count']); ?></div>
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
                    <a href="?delete=1&id=<?php echo $product_id; ?>" 
                       class="btn btn-outline-danger w-100"
                       onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này? Hành động này không thể hoàn tác!');">
                        <i class="fas fa-trash me-2"></i>Xóa Sản Phẩm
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

