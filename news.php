<?php
// Include authentication functions
require_once __DIR__ . '/auth/auth.php';

// Set page title and breadcrumbs
$page_title = 'Tin Tức';
$current_page = 'Tin Tức';
$breadcrumbs = [
    ['url' => 'index.php', 'label' => 'Trang Chủ'],
    ['url' => 'news.php', 'label' => 'Tin Tức']
];

// Get database connection
$db = getConnection();

// Include configuration
require_once __DIR__ . '/includes/config.php';

// Include header
include __DIR__ . '/includes/header.php';

// Pagination settings
$news_per_page = 16;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $news_per_page;

// Get filter parameters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build the base query
$query = "FROM news n 
          INNER JOIN news_categories nc ON n.news_category_id = nc.news_category_id 
          WHERE n.is_published = TRUE";
$params = [];

// Add category filter
if ($category_id > 0) {
    $query .= " AND n.news_category_id = ?";
    $params[] = $category_id;
}

// Add search filter
if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.excerpt LIKE ? OR n.content LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

// Get total news count for pagination
$count_query = "SELECT COUNT(*) as total $query";
try {
    $db = getConnection();
    $stmt = $db->prepare($count_query);
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    $total_news = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    error_log("Error counting news: " . $e->getMessage());
    $total_news = 0;
}
$total_pages = ceil($total_news / $news_per_page);

// Get news with pagination
$query = "SELECT n.*, nc.category_name, nc.category_slug $query 
          ORDER BY n.published_at DESC 
          LIMIT :offset, :per_page";

try {
    $db = getConnection();
    $stmt = $db->prepare($query);
    
    // Add pagination parameters
    $params[':offset'] = (int)$offset;
    $params[':per_page'] = (int)$news_per_page;

    // Bind parameters
    foreach ($params as $key => $value) {
        $param_type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue($key, $value, $param_type);
    }

    $stmt->execute();
    $news_result = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching news: " . $e->getMessage());
    $news_result = [];
}

// Get all categories for filter
try {
    $db = getConnection();
    $categories = $db->query("SELECT * FROM news_categories WHERE is_active = TRUE ORDER BY display_order, category_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent news for sidebar
    $recent_news = $db->query("
        SELECT news_id, title, slug, featured_image, published_at 
        FROM news 
        WHERE is_published = TRUE 
        ORDER BY published_at DESC 
        LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get popular news for sidebar
    $popular_news = $db->query("
    SELECT news_id, title, slug, featured_image, view_count 
    FROM news 
    WHERE is_published = TRUE 
        ORDER BY view_count DESC 
        LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching news data: " . $e->getMessage());
    $categories = [];
    $recent_news = [];
    $popular_news = [];
}

// Get all tags for filter
try {
    $db = getConnection();
    $tags = $db->query("
        SELECT t.news_tag_id as tag_id, t.tag_name, COUNT(ntr.news_id) as news_count 
        FROM news_tags t
        LEFT JOIN news_tag_relations ntr ON t.news_tag_id = ntr.news_tag_id
        GROUP BY t.news_tag_id, t.tag_name
        ORDER BY news_count DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching tags: " . $e->getMessage());
    $tags = [];
}

// Get news categories for sidebar
try {
    $db = getConnection();
    $news_categories = $db->query(
        "SELECT nc.*, COUNT(n.news_id) as news_count 
        FROM news_categories nc
        LEFT JOIN news n ON nc.news_category_id = n.news_category_id AND n.is_published = TRUE
        WHERE nc.is_active = TRUE
        GROUP BY nc.news_category_id
        ORDER BY nc.display_order, nc.category_name"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching news categories: " . $e->getMessage());
    $news_categories = [];
}
?>

<?php include 'includes/components/page-header.php'; ?>

<!-- News Section -->
<section class="products-section section-padding">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-12">
                <!-- Filter Section -->
                <form id="filter-form" method="GET" class="card border-0 shadow-sm rounded-3 p-3 bg-light">
                    <input type="hidden" name="page" value="1">
                    <div class="d-flex flex-wrap align-items-end" style="gap: 15px 25px;">
                        <!-- Category Filter -->
                        <div class="flex-grow-1" style="min-width: 220px;">
                            <label class="form-label small text-muted mb-1 fw-medium">DANH MỤC</label>
                            <select name="category" class="form-select form-select-sm border-1 border-secondary" id="category-filter" style="background-color: #fff;">
                                <option value="">Tất cả tin tức</option>
                                <?php 
                                if (is_array($categories) || $categories instanceof Traversable) {
                                    foreach ($categories as $category): 
                                        $categoryName = $category['category_name'] ?? 'Danh mục ' . ($category['news_category_id'] ?? '');
                                ?>
                                    <option value="<?= htmlspecialchars($category['news_category_id'] ?? '') ?>" <?= ($category_id ?? '') == ($category['news_category_id'] ?? '') ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($categoryName) ?>
                                    </option>
                                <?php 
                                    endforeach; 
                                }
                                ?>
                            </select>
                        </div>

                        <!-- Sort By -->
                        <div style="min-width: 200px;">
                            <label class="form-label small text-muted mb-1 fw-medium">SẮP XẾP THEO</label>
                            <select name="sort" class="form-select form-select-sm border-1 border-secondary" id="sort-by" style="background-color: #fff;">
                                <option value="newest" <?= ($_GET['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="oldest" <?= ($_GET['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
                                <option value="popular" <?= ($_GET['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>Xem nhiều</option>
                            </select>
                        </div>

                        <!-- Search Box -->
                        <div class="flex-grow-1" style="min-width: 300px;">
                            <label class="form-label small text-muted mb-1 fw-medium">TÌM KIẾM</label>
                            <div class="input-group">
                                <input type="text" 
                                       name="search" 
                                       class="form-control form-control-sm border-1 border-secondary" 
                                       id="search" 
                                       placeholder="Nhập từ khóa..." 
                                       value="<?= htmlspecialchars($search) ?>"
                                       style="background-color: #fff;">
                            </div>
                        </div>

                        <!-- Filter Buttons -->
                        <div class="d-flex align-items-end gap-2" style="min-height: 72px; padding-bottom: 5px;">
                            <button type="submit" class="btn btn-primary px-4 py-2" id="apply-filters" style="background-color: #d4af37; border-color: #d4af37; min-width: 100px;">
                                <i class="fas fa-filter me-1"></i> Lọc
                            </button>
                            <a href="<?php echo SITE_URL; ?>/news.php" class="btn btn-outline-secondary px-4 py-2" style="border-color: #d4af37; color: #d4af37; min-width: 100px;">
                                <i class="fas fa-sync-alt me-1"></i> Đặt lại
                            </a>
                        </div>
                    </div>
                </form>

                <!-- News Count -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <p class="mb-0 text-muted">Hiển thị <span class="fw-bold"><?= number_format($total_news) ?></span> bài viết</p>
                </div>

                <!-- News Grid -->
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                    <?php if (count($news_result) > 0): ?>
                        <?php foreach ($news_result as $news): ?>
                            <div class="col">
                                <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                                    <a href="views/news-detail.php?slug=<?= $news['slug'] ?>" class="text-decoration-none">
                                        <div class="position-relative" style="height: 200px; overflow: hidden;">
                                            <img src="<?= !empty($news['featured_image']) ? $news['featured_image'] : 'assets/images/placeholder-news.jpg' ?>" 
                                                 class="card-img-top h-100 w-100" 
                                                 alt="<?= htmlspecialchars($news['title']) ?>"
                                                 style="object-fit: cover;">
                                            <div class="position-absolute top-0 end-0 p-2">
                                                <span class="badge bg-gold"><?= htmlspecialchars($news['category_name']) ?></span>
                                            </div>
                                        </div>
                                        <div class="card-body p-3">
                                            <h5 class="card-title text-dark mb-2" style="font-size: 1rem; min-height: 3rem;">
                                                <?= htmlspecialchars($news['title']) ?>
                                            </h5>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($news['published_at'])) ?>
                                                </small>
                                                <span class="text-gold small">
                                                    Xem thêm <i class="fas fa-arrow-right ms-1"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-newspaper fa-4x text-muted mb-3"></i>
                            <h4 class="font-playfair">Không tìm thấy tin tức nào</h4>
                            <p class="text-muted">Xin lỗi, chúng tôi không tìm thấy bài viết nào phù hợp với yêu cầu của bạn.</p>
                            <a href="<?php echo SITE_URL; ?>/news.php" class="btn btn-gold mt-3">
                                <i class="fas fa-redo me-1"></i> Xem tất cả tin tức
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link text-gold" href="?page=<?= $page - 1 ?><?= $category_id ? '&category='.$category_id : '' ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link text-gold" href="?page=<?= $i ?><?= $category_id ? '&category='.$category_id : '' ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link text-gold" href="?page=<?= $page + 1 ?><?= $category_id ? '&category='.$category_id : '' ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php
// Include related news section
$section_title = 'Tin Tức Liên Quan';

// The related_news array should be passed from the parent template
// or set before including this file
if (isset($related_news) && !empty($related_news)) {
    include 'includes/components/related-news-section.php';
}
?>

<style>
.news-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-radius: 8px;
    overflow: hidden;
}

.news-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
}

.news-card .card-img-top {
    height: 200px;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.news-card:hover .card-img-top {
    transform: scale(1.05);
}

.category-badge {
    position: absolute;
    top: 15px;
    right: 15px;
}

.badge.bg-gold:not(.cart-count) {
    background-color: var(--gold) !important;
    color: #fff;
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 4px;
    text-transform: uppercase;
    font-size: 0.7rem;
    letter-spacing: 0.5px;
}

.page-item.active .page-link {
    background-color: var(--gold) !important;
    border-color: var(--gold) !important;
    color: white !important;
}

.page-link {
    color: var(--gold) !important;
    border: 1px solid var(--light-gold) !important;
    margin: 0 3px;
    border-radius: 4px !important;
}

.page-link:hover {
    background-color: #f8f9fa;
    border-color: var(--gold);
}

.gold-divider {
    width: 80px;
    height: 3px;
    background-color: var(--gold);
    margin: 0 auto 20px;
}

.section-title {
    position: relative;
    font-size: 2rem;
    color: #333;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.section-subtitle {
    color: #6c757d;
    font-size: 1.1rem;
    max-width: 700px;
    margin: 0 auto 30px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .news-card .card-img-top {
        height: 180px;
    }
    
    .section-title {
        font-size: 1.75rem;
    }
}

@media (max-width: 576px) {
    .news-card .card-img-top {
        height: 160px;
    }
    
    .section-title {
        font-size: 1.5rem;
    }
    
    .card-title {
        font-size: 1.1rem;
    }
}
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('News page loaded, checking updateCartCount function...');
    console.log('updateCartCount function exists:', typeof updateCartCount === 'function');
    if (typeof updateCartCount === 'function') {
        updateCartCount();
    } else {
        console.log('updateCartCount function not found, trying direct load...');
        // Fallback: try to load cart count directly
        if (typeof loadCartCount === 'function') {
            loadCartCount();
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>