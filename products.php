<?php 
// Include authentication functions
require_once __DIR__ . '/auth/auth.php';

// Set page title and breadcrumbs
$page_title = 'Sản Phẩm';
$current_page = 'Sản Phẩm';

// Get database connection
$pdo = getConnection();

// Include configuration
require_once __DIR__ . '/includes/config.php';
$breadcrumbs = [
    ['url' => 'index.php', 'label' => 'Trang Chủ'],
    ['url' => 'products.php', 'label' => 'Sản Phẩm']
];

// Include header
include __DIR__ . '/includes/header.php';

// Fetch all active categories
$categories = [];
try {
    $category_query = "SELECT category_id, category_name FROM categories WHERE is_active = 1 ORDER BY display_order, category_name";
    $stmt = $pdo->query($category_query);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log error but don't stop execution
    error_log("Error fetching categories: " . $e->getMessage());
}

// Pagination settings
$products_per_page = 16;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : null;
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : null;

// Build the base query
$query = "SELECT p.*, pi.image_url, c.category_name,
          (SELECT COUNT(*) FROM product_reviews pr WHERE pr.product_id = p.product_id AND pr.is_approved = 1) as review_count,
          (SELECT AVG(rating) FROM product_reviews pr WHERE pr.product_id = p.product_id AND pr.is_approved = 1) as average_rating
          FROM products p
          LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_primary = 1
          LEFT JOIN categories c ON p.category_id = c.category_id
          WHERE p.is_active = 1";

$count_query = "SELECT COUNT(*) as total FROM products p WHERE p.is_active = 1";

// Add filters
$where_conditions = [];
$params = [];
$param_types = [];

// Debug: Log the received category_id
error_log("Category ID from request: " . ($_GET['category'] ?? 'not set'));

if ($category_id) {
    $where_conditions[] = "p.category_id = :category_id";
    $params[':category_id'] = $category_id;
    $param_types[':category_id'] = PDO::PARAM_INT;
    
    // Debug: Log the category filter being applied
    error_log("Applying category filter with ID: " . $category_id);
}

if ($price_min !== null) {
    $where_conditions[] = "p.price >= :price_min";
    $params[':price_min'] = $price_min;
    $param_types[':price_min'] = PDO::PARAM_STR;
}

if ($price_max !== null) {
    $where_conditions[] = "p.price <= :price_max";
    $params[':price_max'] = $price_max;
    $param_types[':price_max'] = PDO::PARAM_STR;
}

// Apply WHERE conditions
if (!empty($where_conditions)) {
    $where_clause = " AND " . implode(" AND ", $where_conditions);
    $query .= $where_clause;
    $count_query .= $where_clause;
}

// Apply sorting
switch ($sort) {
    case 'price_asc':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'popular':
        $query .= " ORDER BY p.view_count DESC";
        break;
    case 'rating':
        $query .= " ORDER BY COALESCE(average_rating, 0) DESC, p.created_at DESC";
        break;
    default: // newest
        $query .= " ORDER BY p.created_at DESC";
}

// Debug: Log the final query
error_log("Final query: " . $query);

// Add pagination
$query .= " LIMIT :limit OFFSET :offset";
$params[':limit'] = $products_per_page;
$params[':offset'] = $offset;
$param_types[':limit'] = PDO::PARAM_INT;
$param_types[':offset'] = PDO::PARAM_INT;

try {
    // Execute products query
    $stmt = $pdo->prepare($query);
    
    // Bind parameters with their types
    foreach ($params as $key => $value) {
        $type = $param_types[$key] ?? PDO::PARAM_STR;
        $stmt->bindValue($key, $value, $type);
    }
    
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Execute count query
    $count_stmt = $pdo->prepare($count_query);
    
    // Bind parameters for count query (excluding limit and offset)
    $count_params = array_filter($params, function($key) {
        return !in_array($key, [':limit', ':offset']);
    }, ARRAY_FILTER_USE_KEY);
    
    foreach ($count_params as $key => $value) {
        $type = $param_types[$key] ?? PDO::PARAM_STR;
        $count_stmt->bindValue($key, $value, $type);
    }
    
    $count_stmt->execute();
    $total_products = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_products / $products_per_page);
    
    // Get categories for filter
    $categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY category_name");
    $categories = $categories->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Log error and show user-friendly message
    error_log('Database Error: ' . $e->getMessage());
    $error_message = 'Có lỗi xảy ra khi tải sản phẩm. Vui lòng thử lại sau.';
    $products = [];
    $total_products = 0;
    $total_pages = 1;
    $categories = [];
}
?>

<!-- Page Header -->
<?php include 'includes/components/page-header.php'; ?>

<!-- Products Section -->
<section class="products-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Horizontal Filters -->
            <div class="col-12 mb-4">
                <form id="filter-form" method="GET" class="card border-0 shadow-sm rounded-3 p-3 bg-light">
                    <input type="hidden" name="page" value="1">
                    <div class="d-flex flex-wrap align-items-end" style="gap: 15px 25px;">
                        <!-- Category Filter -->
                        <div class="flex-grow-1" style="min-width: 220px;">
                            <label class="form-label small text-muted mb-1 fw-medium">DANH MỤC</label>
                            <select name="category" class="form-select form-select-sm border-1 border-secondary" id="category-filter" style="background-color: #fff;">
                                <option value="">Tất cả sản phẩm</option>
                                <?php 
                                if (is_array($categories) || $categories instanceof Traversable) {
                                    foreach ($categories as $category): 
                                        $categoryName = $category['category_name'] ?? 'Danh mục ' . ($category['category_id'] ?? '');
                                ?>
                                    <option value="<?= htmlspecialchars($category['category_id'] ?? '') ?>" <?= ($category_id ?? '') == ($category['category_id'] ?? '') ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($categoryName) ?>
                                    </option>
                                <?php 
                                    endforeach; 
                                }
                                ?>
                            </select>
                        </div>

                        <!-- Price Range -->
                        <div class="flex-grow-1" style="min-width: 300px;">
                            <label class="form-label small text-muted mb-1 fw-medium">KHOẢNG GIÁ</label>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <input type="number" name="price_min" class="form-control form-control-sm border-1 border-secondary" id="price-min" placeholder="Từ" value="<?= $price_min ?? '' ?>" style="background-color: #fff;">
                                <span class="text-muted">-</span>
                                <input type="number" name="price_max" class="form-control form-control-sm border-1 border-secondary" id="price-max" placeholder="Đến" value="<?= $price_max ?? '' ?>" style="background-color: #fff;">
                            </div>
                        </div>

                        <!-- Sort By -->
                        <div style="min-width: 200px;">
                            <label class="form-label small text-muted mb-1 fw-medium">SẮP XẾP THEO</label>
                            <select name="sort" class="form-select form-select-sm border-1 border-secondary" id="sort-by" style="background-color: #fff;">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp đến cao</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá: Cao đến thấp</option>
                                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Phổ biến</option>
                                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Đánh giá cao</option>
                            </select>
                        </div>

                        <!-- Filter Buttons -->
                        <div class="d-flex align-items-end gap-2" style="min-height: 72px; padding-bottom: 5px;">
                            <button type="submit" class="btn btn-primary px-4 py-2" id="apply-filters" style="background-color: #d4af37; border-color: #d4af37; min-width: 100px;">
                                <i class="fas fa-filter me-1"></i> Lọc
                            </button>
                            <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-outline-secondary px-4 py-2" style="border-color: #d4af37; color: #d4af37; min-width: 100px;">
                                <i class="fas fa-sync-alt me-1"></i> Đặt lại
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Products Grid -->
            <div class="col-12">
                <!-- Products Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <p class="mb-0 text-muted">Hiển thị <span class="fw-bold product-count"><?= $total_products ?></span> sản phẩm</p>
                </div>

                <!-- Products Grid -->
                <?php if (count($products) > 0): ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4" id="products-container">
                        <?php foreach ($products as $product): ?>
                            <div class="col">
                                <div class="card product-card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                                    <?php if ($product['badge']): ?>
                                        <div class="product-badge"><?= htmlspecialchars($product['badge']) ?></div>
                                    <?php endif; ?>
                                    <div class="product-image position-relative overflow-hidden">
                                        <a href="views/products-detail.php?id=<?= $product['product_id'] ?>">
                                            <img src="<?= htmlspecialchars($product['image_url'] ?? 'assets/images/placeholder.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($product['product_name']) ?>">
                                        </a>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="text-muted small"><?= htmlspecialchars($product['origin'] ?? 'Khánh Hòa, Việt Nam') ?></span>
                                            <div class="rating">
                                                <?php
                                                $rating = (float)($product['average_rating'] ?? 0);
                                                $full_stars = floor($rating);
                                                $has_half_star = $rating - $full_stars >= 0.5;
                                                $empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);
                                                
                                                for ($i = 0; $i < $full_stars; $i++) {
                                                    echo '<i class="fas fa-star text-warning"></i>';
                                                }
                                                if ($has_half_star) {
                                                    echo '<i class="fas fa-star-half-alt text-warning"></i>';
                                                }
                                                for ($i = 0; $i < $empty_stars; $i++) {
                                                    echo '<i class="far fa-star text-warning"></i>';
                                                }
                                                ?>
                                                <small class="ms-1">(<?= $product['review_count'] ?: 0 ?>)</small>
                                            </div>
                                        </div>
                                        <h5 class="card-title font-playfair mb-2">
                                            <a href="views/products-detail.php?id=<?= $product['product_id'] ?>" class="text-dark text-decoration-none">
                                                <?= htmlspecialchars($product['product_name']) ?>
                                            </a>
                                        </h5>
                                        <p class="card-text text-muted small mb-2">
                                            <?= mb_substr(strip_tags($product['short_description'] ?? $product['description']), 0, 80) ?>...
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <div class="product-price">
                                                <span class="h5 text-gold fw-bold"><?= number_format($product['price'], 0, ',', '.') ?>₫</span>
                                                <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                                                    <span class="text-decoration-line-through text-muted small ms-2"><?= number_format($product['original_price'], 0, ',', '.') ?>₫</span>
                                                    <span class="badge bg-danger ms-2">-<?= round((1 - $product['price'] / $product['original_price']) * 100) ?>%</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="fas fa-search fa-4x text-muted mb-3"></i>
                            <h4 class="font-playfair">Không tìm thấy sản phẩm nào</h4>
                            <p class="text-muted">Xin lỗi, chúng tôi không tìm thấy sản phẩm nào phù hợp với tiêu chí tìm kiếm của bạn.</p>
                        </div>
                        <a href="<?php echo SITE_URL; ?>/products.php" class="btn btn-gold">Xóa Bộ Lọc</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<?php include 'includes/components/cta-section.php'; ?>

<!-- Quick View Modal -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-playfair">Xem Nhanh Sản Phẩm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Quick view content will be loaded here via AJAX -->
                <div class="text-center py-5">
                    <div class="spinner-border text-gold" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle between grid and list view
document.getElementById('grid-view').addEventListener('click', function() {
    document.getElementById('products-container').classList.remove('list-view');
    this.classList.add('active');
    document.getElementById('list-view').classList.remove('active');
    localStorage.setItem('productView', 'grid');
});

document.getElementById('list-view').addEventListener('click', function() {
    document.getElementById('products-container').classList.add('list-view');
// Load saved view preference
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('productView') || 'grid';
    if (savedView === 'grid') {
        document.getElementById('products-container').classList.remove('list-view');
        document.getElementById('grid-view').classList.add('active');
        document.getElementById('list-view').classList.remove('active');
    }
});

// Quick view functionality
document.querySelectorAll('.quick-view').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.dataset.productId;
        // Here you would typically make an AJAX call to load the product details
        // For now, we'll just show the modal
        const modal = new bootstrap.Modal(document.getElementById('quickViewModal'));
        modal.show();
    });
});

// Product click handler
document.querySelectorAll('.product-card').forEach(card => {
    card.addEventListener('click', function(e) {
        // Don't navigate if clicking on a link or button inside the card
        if (e.target.tagName === 'A' || e.target.closest('a, button')) {
            return;
        }
        // Navigate to product detail page when clicking anywhere on the card
        const link = this.querySelector('a[href^="views/products-detail.php"]');
        if (link) {
            window.location.href = link.href;
        }
    });
});
</script>

<!-- Add to Cart Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="addToCartToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-success text-white">
            <i class="fas fa-check-circle me-2"></i>
            <strong class="me-auto">Thành công</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            Sản phẩm đã được thêm vào giỏ hàng!
        </div>
    </div>
</div>

<style>
/* Custom styles for products page */
.product-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
}

.product-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background-color: var(--gold);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 2;
}

.product-image {
    position: relative;
    overflow: hidden;
    background-color: #f8f9fa;
    padding-top: 100%;
}

.product-image img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.product-actions {
    position: absolute;
    bottom: -50px;
    left: 0;
    right: 0;
    display: flex;
    justify-content: center;
    padding: 10px;
    background: rgba(255, 255, 255, 0.9);
    transition: bottom 0.3s ease;
    z-index: 3;
}

.product-card:hover .product-actions {
    bottom: 0;
}

.product-actions .btn {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50% !important;
    transition: all 0.3s ease;
}

.product-actions .btn:hover {
    background-color: var(--gold) !important;
    color: white !important;
}

.rating {
    color: #ffc107;
    font-size: 0.875rem;
}

/* Grid View */
.products-section .grid-view .col {
    flex: 0 0 auto;
    width: 100%;
}

/* Responsive adjustments */
@media (max-width: 767.98px) {
    #products-container.list-view .product-card {
        flex-direction: column;
    }
    
    #products-container.list-view .product-image {
        flex: 0 0 auto;
        height: auto;
        padding-top: 100%;
    }
}

/* Custom pagination styles */
.pagination .page-link {
    color: var(--gold);
    border: 1px solid #dee2e6;
    margin: 0 3px;
    border-radius: 50% !important;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.pagination .page-item.active .page-link {
    background-color: var(--gold);
    border-color: var(--gold);
    color: white;
}

.pagination .page-link:hover {
    background-color: #f8f9fa;
    border-color: #dee2e6;
}

/* Custom form controls */
.form-check-input:checked {
    background-color: var(--gold);
    border-color: var(--gold);
}

.form-select:focus, .form-control:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
}
</style>

<?php include 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // Biến lưu trạng thái hiện tại
    let currentPage = 1;
    let isLoading = false;
    
    // Xử lý khi chọn danh mục
    $('#category-filter').on('change', function() {
        applyFilters();
    });
    
    // Xử lý khi nhấn nút áp dụng bộ lọc
    $('#apply-filters').on('click', function() {
        applyFilters();
    });
    
    // Xử lý khi thay đổi sắp xếp
    $('#sort-by').on('change', function() {
        applyFilters();
    });
    
    // Hàm áp dụng bộ lọc
    function applyFilters() {
        const params = new URLSearchParams(window.location.search);
        
        // Lấy giá trị từ các trường lọc
        const categoryId = $('#category-filter').val();
        const priceMin = $('#price-min').val();
        const priceMax = $('#price-max').val();
        const sortBy = $('#sort-by').val();
        
        // Cập nhật tham số URL
        if (categoryId) params.set('category', categoryId);
        else params.delete('category');
        
        if (priceMin) params.set('price_min', priceMin);
        else params.delete('price_min');
        
        if (priceMax) params.set('price_max', priceMax);
        else params.delete('price_max');
        
        if (sortBy) params.set('sort', sortBy);
        else params.delete('sort');
        
        // Reset về trang đầu tiên khi áp dụng bộ lọc mới
        params.set('page', '1');
        
        // Chuyển hướng với các tham số mới
        window.location.href = 'products.php?' + params.toString();
    }
    
    // Xử lý khi nhấn Enter trong trường giá
    $('#price-min, #price-max').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            applyFilters();
        }
    });

    // Hàm tải sản phẩm
    function loadProducts(page = 1) {
        if (isLoading) return;
        
        isLoading = true;
        currentPage = page;
        
        // Lấy giá trị từ form lọc
        const formData = $('#filter-form').serialize() + '&page=' + page;
        
        // Hiển thị loading
        $('#products-container').html('<div class="text-center py-5"><div class="spinner-border text-gold" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        
        // Gửi yêu cầu AJAX
        $.ajax({
            url: 'ajax/filter_products.php',
            type: 'GET',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Cập nhật nội dung sản phẩm
                    $('#products-container').html(response.html);
                    
                    // Cập nhật số lượng sản phẩm
                    $('.product-count').text(response.total_products);
                    
                    // Cập nhật phân trang
                    updatePagination(response.total_pages, response.current_page);
                } else {
                    showError('Có lỗi xảy ra khi tải sản phẩm. Vui lòng thử lại sau.');
                }
            },
            error: function() {
                showError('Không thể kết nối đến máy chủ. Vui lòng kiểm tra kết nối mạng và thử lại.');
            },
            complete: function() {
                isLoading = false;
            }
        });
    }
    
    // Hàm cập nhật phân trang
    function updatePagination(totalPages, currentPage) {
        const pagination = $('.pagination');
        if (totalPages <= 1) {
            pagination.hide();
            return;
        }
        
        pagination.show();
        
        // Cập nhật trạng thái nút Previous
        pagination.find('.page-item:first').toggleClass('disabled', currentPage <= 1);
        
        // Cập nhật trạng thái nút Next
        pagination.find('.page-item:last').toggleClass('disabled', currentPage >= totalPages);
        
        // Cập nhật số trang
        const pageItems = pagination.find('.page-item:not(:first):not(:last)');
        pageItems.each(function() {
            const pageLink = $(this).find('.page-link');
            const pageNum = parseInt(pageLink.data('page'));
            $(this).toggleClass('active', pageNum === currentPage);
        });
    }
    
    // Hàm hiển thị thông báo lỗi
    function showError(message) {
        $('#products-container').html(`
            <div class="col-12">
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>${message}
                </div>
            </div>
        `);
    }
    
    // Xử lý sự kiện submit form lọc
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        
        // Lấy dữ liệu từ form
        const formData = $(this).serialize();
        
        // Cập nhật URL để phản ánh các bộ lọc hiện tại
        const newUrl = window.location.pathname + '?' + formData;
        window.history.pushState({ path: newUrl }, '', newUrl);
        
        // Tải lại sản phẩm với bộ lọc mới
        loadProducts(1);
    });
    
    // Xử lý sự kiện thay đổi select (để tự động submit khi thay đổi)
    $('#category-filter, #sort-by').on('change', function() {
        $('#filter-form').submit();
    });
    
    // Xử lý sự kiện khi nhấn Enter trong ô nhập giá
    $('#price-min, #price-max').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#filter-form').submit();
        }
    });
    
    // Xử lý sự kiện click phân trang
    $(document).on('click', '.pagination .page-link', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && !$(this).parent().hasClass('disabled') && !$(this).parent().hasClass('active')) {
            loadProducts(page);
            
            // Cuộn lên đầu trang
            $('html, body').animate({
                scrollTop: $('.products-section').offset().top - 100
            }, 300);
        }
    });
    
    // Xử lý sự kiện submit form (ngăn chặn submit mặc định)
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        loadProducts(1);
    });
    
    // Khởi tạo tooltip
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Update cart count when page loads
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    }
});
});
</script>
