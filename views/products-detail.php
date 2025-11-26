<?php
// Include config trước để force HTTPS redirect nếu cần
require_once __DIR__ . '/../includes/config.php';

// Bắt đầu session (config đã được load)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kết nối database
require_once __DIR__ . '/../includes/database.php';
$db = getDB();
$pdo = $db->getConnection();

// Lấy ID sản phẩm từ URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Kiểm tra nếu không có ID hoặc ID không hợp lệ
if ($product_id <= 0) {
    header('HTTP/1.0 404 Not Found');
    include __DIR__ . '/../404.php';
    exit();
}

// Lấy thông tin chi tiết sản phẩm
try {
    $product_query = "
        SELECT p.*, 
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as main_image,
               (SELECT GROUP_CONCAT(image_url) FROM product_images WHERE product_id = p.product_id AND is_primary = 0) as additional_images,
               (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as average_rating,
               (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.product_id AND is_approved = 1) as review_count
        FROM products p
        WHERE p.product_id = :product_id AND p.is_active = 1
    ";
    
    $stmt = $pdo->prepare($product_query);
    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: ' . SITE_URL . '/404.php');
        exit();
    }
    
    // Xử lý danh sách ảnh phụ
    $additional_images = [];
    if (!empty($product['additional_images'])) {
        $additional_images = explode(',', $product['additional_images']);
    }
    
    // Lấy product categories
    $categories_query = "
        SELECT c.category_id, c.category_name, c.category_slug, pcr.is_primary
        FROM categories c
        INNER JOIN product_category_relations pcr ON c.category_id = pcr.category_id
        WHERE pcr.product_id = :product_id
        ORDER BY pcr.is_primary DESC, c.category_name
    ";
    $categories_stmt = $pdo->prepare($categories_query);
    $categories_stmt->execute([':product_id' => $product_id]);
    $product_categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no categories in relations table, use the old category_id from products table
    if (empty($product_categories) && !empty($product['category_id'])) {
        $fallback_category = $pdo->prepare("SELECT category_id, category_name, category_slug FROM categories WHERE category_id = :id");
        $fallback_category->execute(['id' => $product['category_id']]);
        $fallback = $fallback_category->fetch(PDO::FETCH_ASSOC);
        if ($fallback) {
            $product_categories = [array_merge($fallback, ['is_primary' => 1])];
        }
    }
    
    // Lấy product tags
    $tags_query = "
        SELECT pt.tag_id, pt.tag_name, pt.tag_slug
        FROM product_tags pt
        INNER JOIN product_tag_relations ptr ON pt.tag_id = ptr.tag_id
        WHERE ptr.product_id = :product_id
        ORDER BY pt.tag_name
    ";
    $tags_stmt = $pdo->prepare($tags_query);
    $tags_stmt->execute([':product_id' => $product_id]);
    $product_tags = $tags_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy 4 sản phẩm cùng danh mục (sản phẩm liên quan)
    $related_query = "
        SELECT p.*, 
               (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image_url
        FROM products p
        WHERE p.category_id = :category_id 
        AND p.product_id != :exclude_product_id 
        AND p.is_active = 1
        ORDER BY RAND()
        LIMIT 4
    ";
    
    $stmt = $pdo->prepare($related_query);
    $stmt->execute([
        ':category_id' => $product['category_id'],
        ':exclude_product_id' => $product_id
    ]);
    $related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Kiểm tra trạng thái wishlist nếu user đã đăng nhập
    $is_in_wishlist = false;
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        try {
            $wishlist_check = $pdo->prepare("
                SELECT wishlist_id FROM wishlist 
                WHERE user_id = ? AND product_id = ?
            ");
            $wishlist_check->execute([$_SESSION['user_id'], $product_id]);
            $is_in_wishlist = $wishlist_check->fetch() ? true : false;
        } catch (PDOException $e) {
            error_log("Error checking wishlist status: " . $e->getMessage());
        }
    }
    
} catch (PDOException $e) {
    error_log("Error fetching product details: " . $e->getMessage());
    header('Location: /500.php');
    exit();
}

// Include header
$page_title = $product['product_name'] . ' - ' . ($product['meta_title'] ?? 'Chi tiết sản phẩm');
$page_description = $product['meta_description'] ?? $product['short_description'] ?? '';


include __DIR__ . '/../includes/header.php';
?>

<!-- Product Detail Section -->
<section class="product-detail py-5">
    <div class="container">
        <?php
        // Set variables for page header component
        $current_page = $product['product_name'];
        $page_title = $product['product_name'];
        include __DIR__ . '/../includes/components/page-header.php';
        ?>

        <div class="row g-5">
            <!-- Product Images -->
            <div class="col-lg-6">
                <div class="product-gallery">
                    <?php
                    // Helper function to fix image URL and ensure HTTPS for production
                    function fixImageUrl($url) {
                        if (empty($url)) {
                            return strpos($_SERVER['HTTP_HOST'], 'localhost') !== false 
                                ? '/Happy_BirdNest/assets/images/placeholder.jpg'
                                : SITE_URL . '/assets/images/placeholder.jpg';
                        }
                        
                        // If it's already a full URL, ensure HTTPS for production
                        if (preg_match('/^https?:\/\//', $url)) {
                            return ensureHttps($url);
                        }
                        // If it starts with /, check if we need to add Happy_BirdNest
                        elseif (strpos($url, '/') === 0) {
                            // For localhost, might need to add Happy_BirdNest
                            if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                                    return '/Happy_BirdNest' . $url;
                                }
                                return $url;
                            } else {
                                // Production: prepend SITE_URL to ensure HTTPS
                                return SITE_URL . $url;
                            }
                        }
                        // Otherwise, add leading slash
                        else {
                            $url = '/' . ltrim($url, '/');
                            // For localhost, might need to add Happy_BirdNest
                            if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                                    $url = '/Happy_BirdNest' . $url;
                                }
                                return $url;
                            } else {
                                // Production: prepend SITE_URL to ensure HTTPS
                                return SITE_URL . $url;
                            }
                        }
                    }
                    
                    $main_image_url = fixImageUrl($product['main_image'] ?? '');
                    ?>
                    <!-- Main Image -->
                    <div class="main-image mb-3 border rounded-3 overflow-hidden" style="height: 400px; background-color: #f8f9fa;">
                        <img src="<?= htmlspecialchars($main_image_url) ?>" 
                             alt="<?= htmlspecialchars($product['product_name']) ?>" 
                             class="img-fluid w-100 h-100 object-fit-cover"
                             id="main-product-image"
                             onerror="this.src='<?= htmlspecialchars(strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ? '/Happy_BirdNest/assets/images/placeholder.jpg' : SITE_URL . '/assets/images/placeholder.jpg') ?>'; this.onerror=null;">
                    </div>
                    
                    <!-- Thumbnails -->
                    <?php if (!empty($additional_images)): ?>
                        <div class="thumbnails d-flex flex-wrap gap-2">
                            <!-- Main image thumbnail -->
                            <div class="thumbnail border rounded-2 overflow-hidden" style="width: 80px; height: 80px; cursor: pointer;">
                                <img src="<?= htmlspecialchars($main_image_url) ?>" 
                                     alt="" 
                                     class="w-100 h-100 object-fit-cover"
                                     onclick="changeMainImage(this)"
                                     onerror="this.src='<?= htmlspecialchars(strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ? '/Happy_BirdNest/assets/images/placeholder.jpg' : SITE_URL . '/assets/images/placeholder.jpg') ?>'; this.onerror=null;">
                            </div>
                            
                            <!-- Additional images thumbnails -->
                            <?php foreach ($additional_images as $image): ?>
                                <?php $thumb_url = fixImageUrl(trim($image)); ?>
                                <div class="thumbnail border rounded-2 overflow-hidden" style="width: 80px; height: 80px; cursor: pointer;">
                                    <img src="<?= htmlspecialchars($thumb_url) ?>" 
                                         alt="" 
                                         class="w-100 h-100 object-fit-cover"
                                         onclick="changeMainImage(this)"
                                         onerror="this.src='<?= htmlspecialchars(strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ? '/Happy_BirdNest/assets/images/placeholder.jpg' : SITE_URL . '/assets/images/placeholder.jpg') ?>'; this.onerror=null;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <div class="product-info">
                    <?php if (!empty($product['badge'])): ?>
                        <span class="badge bg-warning text-dark mb-2"><?= htmlspecialchars($product['badge']) ?></span>
                    <?php endif; ?>
                    
                    <h1 class="h2 mb-3 font-playfair"><?= htmlspecialchars($product['product_name']) ?></h1>
                    
                    <!-- Rating -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="rating-stars me-2">
                            <?php
                            $rating = round($product['average_rating'] ?? 0);
                            for ($i = 1; $i <= 5; $i++):
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star text-warning"></i>';
                                } else {
                                    echo '<i class="far fa-star text-warning"></i>';
                                }
                            endfor;
                            ?>
                        </div>
                        <span class="text-muted small ms-1">
                            (<?= number_format($product['review_count'] ?? 0) ?> đánh giá)
                        </span>
                    </div>
                    
                    <!-- Price -->
                    <div class="mb-4">
                        <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                            <div class="d-flex align-items-center">
                                <span class="h3 text-gold fw-bold me-3"><?= number_format($product['price'], 0, ',', '.') ?>₫</span>
                                <span class="text-decoration-line-through text-muted me-2"><?= number_format($product['original_price'], 0, ',', '.') ?>₫</span>
                                <span class="badge bg-danger">
                                    -<?= round((1 - $product['price'] / $product['original_price']) * 100) ?>%
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="h3 text-gold fw-bold"><?= number_format($product['price'], 0, ',', '.') ?>₫</div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Short Description -->
                    <?php if (!empty($product['short_description'])): ?>
                        <div class="mb-4">
                            <h3 class="h5 mb-2">Mô tả ngắn</h3>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($product['short_description'])) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Quantity and Add to Cart -->
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="quantity-selector d-flex align-items-center border rounded-2" style="width: fit-content;">
                            <button type="button" class="btn btn-link text-decoration-none px-3 py-2" onclick="updateQuantity('decrease')">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" id="quantity" value="1" min="1" max="100" class="form-control text-center border-0 shadow-none" style="width: 60px;">
                            <button type="button" class="btn btn-link text-decoration-none px-3 py-2" onclick="updateQuantity('increase')">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary flex-grow-1 py-2" id="add-to-cart" style="background-color: #d4af37; border-color: #d4af37;">
                            <i class="fas fa-shopping-cart me-2"></i>Thêm vào giỏ hàng
                        </button>
                        <!-- Wishlist Button -->
                        <button type="button" class="btn btn-outline-danger wishlist-btn <?= $is_in_wishlist ? 'active' : '' ?>" id="wishlist-btn" data-product-id="<?= $product_id ?>" title="<?= $is_in_wishlist ? 'Xóa khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                            <i class="<?= $is_in_wishlist ? 'fas' : 'far' ?> fa-heart"></i>
                        </button>
                    </div>
                    
                    <!-- Category and SKU -->
                    <div class="product-meta border-top pt-3">
                        <?php if (!empty($product_categories)): ?>
                            <div class="mb-2">
                                <span class="text-muted">Danh mục:</span>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    <?php foreach ($product_categories as $category): ?>
                                        <a href="<?php echo SITE_URL; ?>/products?category=<?= $category['category_id'] ?>" 
                                           class="text-decoration-none">
                                            <?= htmlspecialchars($category['category_name']) ?>
                                            <?php if ($category['is_primary']): ?>
                                                <span class="badge bg-warning text-dark ms-1">Chính</span>
                                            <?php endif; ?>
                                        </a>
                                        <?php if ($category !== end($product_categories)): ?>
                                            <span class="text-muted">,</span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['sku'])): ?>
                            <div class="mb-2">
                                <span class="text-muted">Mã sản phẩm:</span>
                                <span class="ms-2"><?= htmlspecialchars($product['sku']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product['stock_quantity'])): ?>
                            <div class="mb-2">
                                <span class="text-muted">Tình trạng:</span>
                                <span class="ms-2 text-success">
                                    <i class="fas fa-check-circle"></i> Còn hàng (<?= $product['stock_quantity'] ?> sản phẩm)
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="mb-2">
                                <span class="text-muted">Tình trạng:</span>
                                <span class="ms-2 text-danger">
                                    <i class="fas fa-times-circle"></i> Hết hàng
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($product_tags)): ?>
                            <div class="mb-2">
                                <span class="text-muted">Tags:</span>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php foreach ($product_tags as $tag): ?>
                                        <a href="<?php echo SITE_URL; ?>/products?tag=<?= htmlspecialchars($tag['tag_slug']) ?>" 
                                           class="badge bg-secondary text-decoration-none">
                                            <i class="fas fa-tag me-1"></i><?= htmlspecialchars($tag['tag_name']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Tabs -->
        <div class="row mt-5">
            <div class="col-12">
                <ul class="nav nav-tabs border-0" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab">
                            Mô tả sản phẩm
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab">
                            Thông số kỹ thuật
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                            Đánh giá (<?= number_format($product['review_count'] ?? 0) ?>)
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-4 border border-top-0 rounded-bottom-3" id="productTabsContent">
                    <!-- Description Tab -->
                    <div class="tab-pane fade show active" id="description" role="tabpanel">
                        <?= !empty($product['description']) ? $product['description'] : '<p class="mb-0">Đang cập nhật...</p>' ?>
                    </div>
                    
                    <!-- Specifications Tab -->
                    <div class="tab-pane fade" id="specs" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <tbody>
                                    <?php if (!empty($product['sku'])): ?>
                                        <tr>
                                            <th style="width: 30%;">Mã sản phẩm (SKU)</th>
                                            <td><?= htmlspecialchars($product['sku']) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($product['weight'])): ?>
                                        <tr>
                                            <th>Khối lượng</th>
                                            <td><?= number_format($product['weight'], 2) ?> gram</td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($product['origin'])): ?>
                                        <tr>
                                            <th>Xuất xứ</th>
                                            <td><?= htmlspecialchars($product['origin']) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($product['expiry_months'])): ?>
                                        <tr>
                                            <th>Hạn sử dụng</th>
                                            <td><?= $product['expiry_months'] ?> tháng</td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($product['stock_quantity'])): ?>
                                        <tr>
                                            <th>Tồn kho</th>
                                            <td><?= number_format($product['stock_quantity']) ?> sản phẩm</td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($product['storage_instructions'])): ?>
                                        <tr>
                                            <th>Hướng dẫn bảo quản</th>
                                            <td><?= nl2br(htmlspecialchars($product['storage_instructions'])) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                        <?php 
                                    // Hiển thị specifications JSON nếu có
                                    if (!empty($product['specifications'])): 
                                        $specs = json_decode($product['specifications'], true);
                                        if (is_array($specs)): 
                                            foreach ($specs as $key => $value): 
                                                if (!empty($value)):
                                        ?>
                                            <tr>
                                            <th><?= htmlspecialchars($key) ?></th>
                                                <td><?= htmlspecialchars($value) ?></td>
                                            </tr>
                                        <?php 
                                                endif;
                                            endforeach; 
                                        endif;
                                        endif; 
                                        ?>
                                    
                                    <?php if (empty($product['sku']) && empty($product['weight']) && empty($product['origin']) && empty($product['expiry_months']) && empty($product['storage_instructions']) && empty($product['specifications'])): ?>
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">
                                                <i class="fas fa-info-circle me-2"></i>Đang cập nhật thông tin chi tiết...
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <?php
                        // Lấy đánh giá sản phẩm
                        try {
                            $reviews_query = "
                                SELECT pr.*, u.first_name, u.last_name, u.avatar_url
                                FROM product_reviews pr
                                LEFT JOIN users u ON pr.user_id = u.user_id
                                WHERE pr.product_id = :product_id AND pr.is_approved = 1
                                ORDER BY pr.created_at DESC
                                LIMIT 5
                            ";
                            
                            $stmt = $pdo->prepare($reviews_query);
                            $stmt->execute([':product_id' => $product_id]);
                            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (!empty($reviews)): 
                        ?>
                                <div class="reviews-list">
                                    <?php foreach ($reviews as $review): ?>
                                        <div class="review-item border-bottom pb-4 mb-4">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <?php if (!empty($review['avatar_url'])): ?>
                                                            <img src="<?= htmlspecialchars(ensureHttps($review['avatar_url'])) ?>" 
                                                                 alt="" 
                                                                 class="rounded-circle" 
                                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" 
                                                                 style="width: 50px; height: 50px;">
                                                                <i class="fas fa-user text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">
                                                            <?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?>
                                                        </h6>
                                                        <div class="rating-stars">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <?php if ($i <= $review['rating']): ?>
                                                                    <i class="fas fa-star text-warning"></i>
                                                                <?php else: ?>
                                                                    <i class="far fa-star text-warning"></i>
                                                                <?php endif; ?>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <span class="text-muted small">
                                                    <?= date('d/m/Y', strtotime($review['created_at'])) ?>
                                                </span>
                                            </div>
                                            <div class="ps-5">
                                                <?php if (!empty($review['title'])): ?>
                                                    <h6 class="mb-2"><?= htmlspecialchars($review['title']) ?></h6>
                                                <?php endif; ?>
                                                <p class="mb-0"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <?php if ($product['review_count'] > 5): ?>
                                    <div class="text-center mt-4">
                                        <a href="#" class="btn btn-outline-primary">Xem thêm đánh giá</a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="far fa-comment-dots fa-3x text-muted mb-3"></i>
                                    <p class="mb-0">Chưa có đánh giá nào cho sản phẩm này.</p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Review Form -->
                            <div class="mt-5 pt-4 border-top">
                                <h5 class="mb-4">Viết đánh giá</h5>
                                <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                                <form id="review-form">
                                    <input type="hidden" name="product_id" value="<?= $product_id ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Đánh giá của bạn</label>
                                        <div class="rating-input mb-2">
                                            <input type="radio" id="star5" name="rating" value="5">
                                            <label for="star5" title="5 sao"><i class="far fa-star"></i></label>
                                            
                                            <input type="radio" id="star4" name="rating" value="4">
                                            <label for="star4" title="4 sao"><i class="far fa-star"></i></label>
                                            
                                            <input type="radio" id="star3" name="rating" value="3">
                                            <label for="star3" title="3 sao"><i class="far fa-star"></i></label>
                                            
                                            <input type="radio" id="star2" name="rating" value="2">
                                            <label for="star2" title="2 sao"><i class="far fa-star"></i></label>
                                            
                                            <input type="radio" id="star1" name="rating" value="1" required>
                                            <label for="star1" title="1 sao"><i class="far fa-star"></i></label>
                                        </div>
                                    </div>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="text" class="form-control" id="reviewer_name" name="reviewer_name" placeholder="Họ và tên" required>
                                                <label for="reviewer_name">Họ và tên *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-floating">
                                                <input type="email" class="form-control" id="reviewer_email" name="reviewer_email" placeholder="Email" required>
                                                <label for="reviewer_email">Email *</label>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-floating">
                                                <input type="text" class="form-control" id="review_title" name="review_title" placeholder="Tiêu đề đánh giá">
                                                <label for="review_title">Tiêu đề đánh giá</label>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-floating">
                                                <textarea class="form-control" id="review_comment" name="review_comment" placeholder="Nội dung đánh giá" style="height: 120px" required></textarea>
                                                <label for="review_comment">Nội dung đánh giá *</label>
                                            </div>
                                            <div class="form-text">Đánh giá của bạn sẽ được kiểm duyệt trước khi hiển thị.</div>
                                        </div>
                                        <div class="col-12">
                                            <button type="button" id="submit-review-btn" class="btn btn-primary" onclick="submitReview()">Gửi đánh giá</button>
                                        </div>
                                    </div>
                                </form>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Vui lòng đăng nhập để gửi đánh giá</strong>
                                    <p class="mb-0 mt-2">Bạn cần đăng nhập để có thể gửi đánh giá cho sản phẩm này.</p>
                                    <div class="mt-3">
                                        <a href="<?php echo SITE_URL; ?>/login" class="btn btn-primary me-2">Đăng nhập</a>
                                        <a href="<?php echo SITE_URL; ?>/register" class="btn btn-outline-primary">Đăng ký</a>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                        <?php
                        } catch (PDOException $e) {
                            error_log("Error fetching product reviews: " . $e->getMessage());
                            echo '<div class="alert alert-warning">Có lỗi xảy ra khi tải đánh giá. Vui lòng thử lại sau.</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related Products -->
<?php if (!empty($related_products)): ?>
    <?php
    $section_title = 'Sản phẩm liên quan';
    $section_subtitle = 'Những sản phẩm tương tự bạn có thể quan tâm';
    include __DIR__ . '/../includes/components/related-section.php';
    ?>
<?php endif; ?>

<!-- JavaScript will be moved to footer -->

<!-- Styles -->
<style>
/* Nút gửi đánh giá */
#review-form .btn-primary {
    background-color: #d4af37; /* Màu vàng gold giống trang chủ */
    border-color: #d4af37;
    color: #000;
    padding: 0.5rem 2rem;
    font-weight: 500;
    transition: all 0.3s ease;
    border-radius: 50px;
    text-transform: uppercase;
    font-size: 0.9rem;
    letter-spacing: 0.5px;
}

#review-form .btn-primary:hover {
    background-color: #c19b2e; /* Màu vàng đậm hơn khi hover */
    border-color: #c19b2e;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
    color: #000;
}

/* Product Gallery */
.product-gallery .main-image {
    border: 1px solid #eee;
    border-radius: 0.5rem;
    overflow: hidden;
    margin-bottom: 1rem;
}

.thumbnail {
    border: 2px solid transparent;
    transition: all 0.3s ease;
    border-radius: 0.5rem;
}

.thumbnail:hover, .thumbnail.active {
    border-color: #d4af37;
}

.thumbnail img {
    transition: transform 0.3s ease;
}

.thumbnail:hover img {
    transform: scale(1.1);
}

/* Product Info */
.text-gold {
    color: #d4af37;
}

.quantity-selector {
    border: 1px solid #dee2e6;
    border-radius: 0.5rem;
    overflow: hidden;
}

.quantity-selector .btn {
    padding: 0.25rem 0.75rem;
}

.quantity-selector input {
    max-width: 50px;
    text-align: center;
    border: none;
    background: transparent;
    -moz-appearance: textfield;
    appearance: textfield;
}

.quantity-selector input::-webkit-outer-spin-button,
.quantity-selector input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* Tabs */
.nav-tabs .nav-link {
    color: #6c757d;
    font-weight: 500;
    border: none;
    border-bottom: 2px solid transparent;
    padding: 0.75rem 1.5rem;
    margin-right: 0.5rem;
    transition: all 0.3s ease;
}

.nav-tabs .nav-link:hover {
    border-color: transparent;
    color: #d4af37;
}

.nav-tabs .nav-link.active {
    color: #d4af37;
    background: none;
    border: none;
    border-bottom: 2px solid #d4af37;
}

/* Rating */
.rating-stars {
    color: #ffc107;
    font-size: 0.9rem;
}

.rating-input {
    direction: rtl;
    unicode-bidi: bidi-override;
    text-align: left;
}

.rating-input input {
    display: none;
}

.rating-input label {
    display: inline-block;
    cursor: pointer;
    color: #ddd;
    font-size: 1.5rem;
    padding: 0 2px;
}

.rating-input label:hover,
.rating-input label:hover ~ label,
.rating-input input:checked ~ label {
    color: #ffc107;
}

.rating-input label i {
    transition: all 0.2s ease;
}

/* Review Form */
#review-form .form-floating>label {
    padding: 1rem 1.5rem;
}

#review-form .form-control {
    padding: 1rem 1.5rem;
    border-radius: 0.5rem;
    height: auto;
}

#review-form textarea.form-control {
    min-height: 120px;
}

/* Wishlist Button */
.wishlist-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    border: 2px solid #dc3545;
    background: transparent;
    color: #dc3545;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    position: relative;
    overflow: hidden;
}

.wishlist-btn:hover {
    background: #dc3545;
    color: white;
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

.wishlist-btn.active {
    background: #dc3545;
    color: white;
    border-color: #dc3545;
}

.wishlist-btn.active i {
    animation: heartBeat 0.6s ease-in-out;
}

.wishlist-btn i {
    transition: all 0.3s ease;
}

.wishlist-btn:hover i {
    transform: scale(1.2);
}

@keyframes heartBeat {
    0% { transform: scale(1); }
    50% { transform: scale(1.3); }
    100% { transform: scale(1); }
}

/* Responsive */
@media (max-width: 767.98px) {
    .product-gallery {
        margin-bottom: 2rem;
    }
    
    .nav-tabs .nav-link {
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
    }
    
    .wishlist-btn {
        width: 45px;
        height: 45px;
        font-size: 1.1rem;
    }
}
</style>

<?php
// Include footer
include __DIR__ . '/../includes/footer.php';
?>

<!-- Product Detail JavaScript -->
<script>
// Change main product image when clicking on thumbnail
function changeMainImage(element) {
    const mainImage = document.getElementById('main-product-image');
    mainImage.src = element.src;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('border-primary');
    });
    element.parentElement.classList.add('border-primary');
}

// Update quantity
function updateQuantity(action) {
    const quantityInput = document.getElementById('quantity');
    let quantity = parseInt(quantityInput.value);
    
    if (action === 'increase' && quantity < 100) {
        quantityInput.value = quantity + 1;
    } else if (action === 'decrease' && quantity > 1) {
        quantityInput.value = quantity - 1;
    }
}

// Function to submit review
function submitReview() {
    console.log('submitReview function called!');
    
    // Basic validation
    const rating = $('input[name="rating"]:checked').val();
    console.log('Rating selected:', rating);
    
    if (!rating) {
        alert('Vui lòng chọn số sao đánh giá');
        return false;
    }
    
    // Get form data
    const formData = $('#review-form').serialize();
    console.log('Form data:', formData);
    
    // Show loading state
    const $submitBtn = $('#submit-review-btn');
    const originalText = $submitBtn.html();
    $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang gửi...');
    
    // Submit form via AJAX
    $.ajax({
        url: '<?php echo SITE_URL; ?>/api/submit-review.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            console.log('AJAX Success:', response);
            if (response.success) {
                // Show success message
                const toast = `
                    <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="fas fa-check-circle me-2"></i> ${response.message}
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `;
                
                const $toast = $(toast).appendTo('body');
                const bsToast = new bootstrap.Toast($toast[0]);
                bsToast.show();
                
                // Reset form
                $('#review-form')[0].reset();
                $('.rating-input label i').removeClass('fas text-warning').addClass('far');
                
                // Reload page to show new review
                setTimeout(() => {
                    location.reload();
                }, 2000);
                
                // Remove toast after 5 seconds
                setTimeout(() => {
                    bsToast.dispose();
                    $toast.remove();
                }, 5000);
            } else {
                // Show error message
                let errorMessage = response.message || 'Có lỗi xảy ra khi gửi đánh giá';
                if (response.errors && response.errors.length > 0) {
                    errorMessage = response.errors.join('<br>');
                }
                
                // Nếu yêu cầu đăng nhập, redirect đến trang login
                if (response.require_login) {
                    window.location.href = '<?php echo SITE_URL; ?>/login';
                    return;
                }
                
                const toast = `
                    <div class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="fas fa-exclamation-circle me-2"></i> ${errorMessage}
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `;
                
                const $toast = $(toast).appendTo('body');
                const bsToast = new bootstrap.Toast($toast[0]);
                bsToast.show();
                
                // Remove toast after 5 seconds
                setTimeout(() => {
                    bsToast.dispose();
                    $toast.remove();
                }, 5000);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            
            // Show error message
            const toast = `
                <div class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-exclamation-circle me-2"></i> Có lỗi xảy ra khi gửi đánh giá. Vui lòng thử lại.
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;
            
            const $toast = $(toast).appendTo('body');
            const bsToast = new bootstrap.Toast($toast[0]);
            bsToast.show();
            
            // Remove toast after 5 seconds
            setTimeout(() => {
                bsToast.dispose();
                $toast.remove();
            }, 5000);
        },
        complete: function() {
            // Reset button state
            $submitBtn.prop('disabled', false).html(originalText);
        }
    });
}

// Wait for jQuery to be ready
$(document).ready(function() {
    console.log('jQuery ready - product detail page initialized');
    
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Rating stars hover effect
    $('.rating-input label').hover(
        function() {
            const rating = $(this).prev('input').val();
            $(this).prevAll('label').addBack().find('i').removeClass('far').addClass('fas text-warning');
            $(this).nextAll('label').find('i').removeClass('fas text-warning').addClass('far');
        },
        function() {
            $('.rating-input label').each(function() {
                const $input = $(this).prev('input');
                if ($input.is(':checked')) {
                    $(this).prevAll('label').addBack().find('i').removeClass('far').addClass('fas text-warning');
                } else {
                    $(this).find('i').removeClass('fas text-warning').addClass('far');
                }
            });
        }
    );
    
    // Rating stars click
    $('.rating-input input').on('change', function() {
        const rating = $(this).val();
        $(this).prevAll('label').addBack().find('i').removeClass('far').addClass('fas text-warning');
        $(this).nextAll('label').find('i').removeClass('fas text-warning').addClass('far');
    });
    
    // Add to cart
    $('#add-to-cart').on('click', function(e) {
        e.preventDefault();
        const productId = <?= $product_id ?>;
        const quantity = parseInt($('#quantity').val());
        
        // Show loading state
        const $btn = $(this);
        const originalText = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang thêm...');
        
        // Make AJAX request to add to cart
        $.ajax({
            url: '<?php echo SITE_URL; ?>/api/add-to-cart.php',
            type: 'POST',
            data: {
                product_id: productId,
                quantity: quantity
            },
            dataType: 'json',
            success: function(response) {
                console.log('Add to cart response:', response);
                
                if (response.success) {
                    // Show success message
                    const toast = `
                        <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                            <div class="d-flex">
                                <div class="toast-body">
                                    <i class="fas fa-check-circle me-2"></i> ${response.message}
                                </div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    `;
                    
                    const $toast = $(toast).appendTo('body');
                    const bsToast = new bootstrap.Toast($toast[0]);
                    bsToast.show();
                    
                    // Update cart count in header
                    if (typeof updateCartCount === 'function') {
                        updateCartCount();
                    }
                    
                    // Remove toast after 3 seconds
                    setTimeout(() => {
                        bsToast.dispose();
                        $toast.remove();
                    }, 3000);
                    
                } else {
                    // Show error message
                    let errorMessage = response.message || 'Có lỗi xảy ra khi thêm sản phẩm vào giỏ hàng';
                    
                    // If requires login, show login modal
                    if (response.require_login) {
                        showLoginRequired();
                        return;
                    }
                    
                    const toast = `
                        <div class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                            <div class="d-flex">
                                <div class="toast-body">
                                    <i class="fas fa-exclamation-circle me-2"></i> ${errorMessage}
                                </div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    `;
                    
                    const $toast = $(toast).appendTo('body');
                    const bsToast = new bootstrap.Toast($toast[0]);
                    bsToast.show();
                    
                    // Remove toast after 5 seconds
                    setTimeout(() => {
                        bsToast.dispose();
                        $toast.remove();
                    }, 5000);
                }
            },
            error: function(xhr, status, error) {
                console.error('Add to cart AJAX error:', error);
                
                // Show error message
                const toast = `
                    <div class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="fas fa-exclamation-circle me-2"></i> Có lỗi xảy ra khi thêm sản phẩm vào giỏ hàng
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `;
                
                const $toast = $(toast).appendTo('body');
                const bsToast = new bootstrap.Toast($toast[0]);
                bsToast.show();
                
                // Remove toast after 5 seconds
                setTimeout(() => {
                    bsToast.dispose();
                    $toast.remove();
                }, 5000);
            },
            complete: function() {
                // Reset button state
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Test if wishlist button exists
    const $wishlistBtn = $('#wishlist-btn');
    console.log('Wishlist button found:', $wishlistBtn.length);
    
    if ($wishlistBtn.length === 0) {
        console.error('Wishlist button not found!');
        return;
    }
    
    // Initialize wishlist button state
    const isInWishlist = $wishlistBtn.hasClass('active');
    console.log('Initial wishlist state:', isInWishlist);
    
    // Wishlist functionality
    $('#wishlist-btn').on('click', function(e) {
        e.preventDefault();
        console.log('Wishlist button clicked!');
        
        // Check if user is logged in
        <?php if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])): ?>
        // User not logged in - show login modal or redirect
        console.log('User not logged in, showing login modal');
        showLoginRequired();
        return;
        <?php endif; ?>
        
        const productId = $(this).data('product-id');
        const $btn = $(this);
        const $icon = $btn.find('i');
        
        console.log('Product ID:', productId);
        console.log('Button state:', $btn.hasClass('active'));
        
        // Toggle button state
        $btn.prop('disabled', true);
        
        // Show loading state
        const originalIcon = $icon.attr('class');
        $icon.removeClass().addClass('fas fa-spinner fa-spin');
        
        // Make AJAX request to toggle wishlist
        $.ajax({
            url: '<?php echo SITE_URL; ?>/api/wishlist-toggle.php',
            type: 'POST',
            data: {
                product_id: productId,
                action: $btn.hasClass('active') ? 'remove' : 'add'
            },
            dataType: 'json',
            success: function(response) {
                console.log('AJAX Success:', response);
                if (response.success) {
                    // Toggle active state
                    $btn.toggleClass('active');
                    
                    // Update icon
                    if ($btn.hasClass('active')) {
                        $icon.removeClass('fas fa-spinner fa-spin').addClass('fas fa-heart');
                        $btn.attr('title', 'Xóa khỏi yêu thích');
                        
                        // Show success message
                        showToast('success', 'Đã thêm vào danh sách yêu thích!');
                    } else {
                        $icon.removeClass('fas fa-spinner fa-spin').addClass('far fa-heart');
                        $btn.attr('title', 'Thêm vào yêu thích');
                        
                        // Show success message
                        showToast('success', 'Đã xóa khỏi danh sách yêu thích!');
                    }
                } else {
                    // Show error message
                    console.log('Response error:', response.message);
                    showToast('error', response.message || 'Có lỗi xảy ra!');
                    
                    // Reset icon
                    $icon.removeClass('fas fa-spinner fa-spin').addClass(originalIcon);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText);
                console.error('Status:', status);
                console.error('Error:', error);
                showToast('error', 'Có lỗi xảy ra khi xử lý yêu cầu!');
                
                // Reset icon
                $icon.removeClass('fas fa-spinner fa-spin').addClass(originalIcon);
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });
    
    // Function to show login required modal
    function showLoginRequired() {
        const modal = `
            <div class="modal fade" id="loginRequiredModal" tabindex="-1" aria-labelledby="loginRequiredModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header border-0">
                            <h5 class="modal-title" id="loginRequiredModalLabel">
                                <i class="fas fa-lock text-warning me-2"></i>
                                Yêu cầu đăng nhập
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center py-4">
                            <div class="mb-4">
                                <i class="fas fa-heart text-danger" style="font-size: 3rem;"></i>
                            </div>
                            <h6 class="mb-3">Để thêm sản phẩm vào yêu thích</h6>
                            <p class="text-muted mb-4">Bạn cần đăng nhập để sử dụng tính năng này.</p>
                            <div class="d-flex gap-3 justify-content-center">
                                <a href="<?php echo SITE_URL; ?>/auth/login.php" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập
                                </a>
                                <a href="<?php echo SITE_URL; ?>/auth/register.php" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-2"></i>Đăng ký
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal
        $('#loginRequiredModal').remove();
        
        // Add modal to body
        $('body').append(modal);
        
        // Show modal
        const bsModal = new bootstrap.Modal(document.getElementById('loginRequiredModal'));
        bsModal.show();
        
        // Remove modal after it's hidden
        $('#loginRequiredModal').on('hidden.bs.modal', function() {
            $(this).remove();
        });
    }
    
    // Function to show toast notifications
    function showToast(type, message) {
        const bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
        const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        
        const toast = `
            <div class="toast align-items-center text-white ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas ${iconClass} me-2"></i> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        const $toast = $(toast).appendTo('body');
        const bsToast = new bootstrap.Toast($toast[0]);
        bsToast.show();
        
        // Remove toast after 3 seconds
        setTimeout(() => {
            bsToast.dispose();
            $toast.remove();
        }, 3000);
    }
    
    // Test function for debugging
    window.testWishlist = function() {
        console.log('=== WISHLIST DEBUG TEST ===');
        console.log('jQuery loaded:', typeof $ !== 'undefined');
        console.log('Wishlist button:', $('#wishlist-btn').length);
        console.log('Button data:', $('#wishlist-btn').data());
        console.log('Button classes:', $('#wishlist-btn').attr('class'));
        console.log('User logged in:', <?= isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) ? 'true' : 'false' ?>);
        
        // Test AJAX call
        $.ajax({
            url: '<?php echo SITE_URL; ?>/api/wishlist-toggle.php',
            type: 'POST',
            data: {
                product_id: <?= $product_id ?>,
                action: 'add'
            },
            dataType: 'json',
            success: function(response) {
                console.log('Test AJAX Success:', response);
            },
            error: function(xhr, status, error) {
                console.log('Test AJAX Error:', xhr.responseText);
                console.log('Status:', status);
                console.log('Error:', error);
            }
        });
    };
});
</script>