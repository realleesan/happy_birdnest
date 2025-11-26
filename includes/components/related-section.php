<?php
/**
 * Related Products Section
 * 
 * @param array $products Mảng các sản phẩm liên quan
 * @param string $section_title Tiêu đề section
 * @param string $section_subtitle Mô tả section (tùy chọn)
 */
if (!isset($products) || empty($products)) {
    return; // Không hiển thị nếu không có sản phẩm
}
?>

<section class="related-products py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title font-playfair mb-3"><?= htmlspecialchars($section_title) ?></h2>
            <?php if (!empty($section_subtitle)): ?>
                <p class="text-muted"><?= htmlspecialchars($section_subtitle) ?></p>
            <?php endif; ?>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php foreach ($products as $product): ?>
                <div class="col">
                    <div class="card product-card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                        <?php if (!empty($product['badge'])): ?>
                            <div class="product-badge"><?= htmlspecialchars($product['badge']) ?></div>
                        <?php endif; ?>
                        
                        <div class="product-image position-relative overflow-hidden">
                            <a href="<?php echo SITE_URL; ?>/products/<?= $product['product_id'] ?>">
                                <?php
                                // Fix image URL for localhost and ensure HTTPS for production
                                $img_url = $product['image_url'] ?? 'assets/images/placeholder.jpg';
                                if (!empty($img_url)) {
                                    if (preg_match('/^https?:\/\//', $img_url)) {
                                        // Full URL, ensure HTTPS for production
                                        $img_url = ensureHttps($img_url);
                                    } elseif (strpos($img_url, '/') === 0) {
                                        // Already absolute path
                                        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                            if (strpos($img_url, '/Happy_BirdNest/') === false && strpos($img_url, '/uploads/') !== false) {
                                                $img_url = '/Happy_BirdNest' . $img_url;
                                            }
                                        } else {
                                            // Production: prepend SITE_URL to ensure HTTPS
                                            $img_url = SITE_URL . $img_url;
                                        }
                                    } else {
                                        $img_url = '/' . ltrim($img_url, '/');
                                        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                            if (strpos($img_url, '/Happy_BirdNest/') === false && strpos($img_url, '/uploads/') !== false) {
                                                $img_url = '/Happy_BirdNest' . $img_url;
                                            }
                                        } else {
                                            // Production: prepend SITE_URL to ensure HTTPS
                                            $img_url = SITE_URL . $img_url;
                                        }
                                    }
                                } else {
                                    $img_url = strpos($_SERVER['HTTP_HOST'], 'localhost') !== false 
                                        ? '/Happy_BirdNest/assets/images/placeholder.jpg'
                                        : SITE_URL . '/assets/images/placeholder.jpg';
                                }
                                ?>
                                <img src="<?= htmlspecialchars($img_url) ?>" 
                                     class="card-img-top" 
                                     alt="<?= htmlspecialchars($product['product_name']) ?>"
                                     onerror="this.src='<?= htmlspecialchars(strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ? '/Happy_BirdNest/assets/images/placeholder.jpg' : SITE_URL . '/assets/images/placeholder.jpg') ?>'; this.onerror=null;">
                            </a>
                        </div>
                        
                        <div class="card-body">
                            <h3 class="h5 card-title mb-2">
                                <a href="<?php echo SITE_URL; ?>/products/<?= $product['product_id'] ?>" class="text-dark text-decoration-none">
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </a>
                            </h3>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="product-price">
                                    <span class="h5 text-gold fw-bold"><?= number_format($product['price'], 0, ',', '.') ?>₫</span>
                                    <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                                        <span class="text-decoration-line-through text-muted small ms-2">
                                            <?= number_format($product['original_price'], 0, ',', '.') ?>₫
                                        </span>
                                        <span class="badge bg-danger ms-2">
                                            -<?= round((1 - $product['price'] / $product['original_price']) * 100) ?>%
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<style>
/* Product card styles */
.product-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1) !important;
}

.product-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background-color: #d4af37;
    color: white;
    padding: 3px 10px;
    border-radius: 3px;
    font-size: 0.8rem;
    font-weight: 500;
    z-index: 2;
}

.product-image {
    height: 200px;
    overflow: hidden;
    background-color: #f8f9fa;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.text-gold {
    color: #d4af37;
}

/* Responsive adjustments */
@media (max-width: 767.98px) {
    .product-image {
        height: 160px;
    }
}
</style>
