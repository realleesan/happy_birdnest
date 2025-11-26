<?php
// Include configuration
require_once __DIR__ . '/../includes/config.php';

// Include database connection
require_once __DIR__ . '/../includes/database.php';

// Get database instance
$db = getDB();
$pdo = $db->getConnection();

// Check if slug is provided
if (!isset($_GET['slug']) || empty($_GET['slug'])) {
    header('Location: ' . SITE_URL . '/news');
    exit();
}

$slug = $_GET['slug'];

// Get news details
$news_query = "
    SELECT n.*, nc.category_name, nc.category_slug, 
           n.author_name
    FROM news n
    INNER JOIN news_categories nc ON n.news_category_id = nc.news_category_id
    WHERE n.slug = ? AND n.is_published = TRUE
";

$stmt = $pdo->prepare($news_query);
$stmt->execute([$slug]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

// If news not found, redirect to news listing
if (!$news) {
    // Get related news in the same category
    $related_news_query = "
        SELECT n.*, nc.category_name, nc.category_slug
        FROM news n
        INNER JOIN news_categories nc ON n.news_category_id = nc.news_category_id
        WHERE n.news_id != :news_id 
        AND n.news_category_id = :category_id 
        AND n.is_published = TRUE
        ORDER BY n.published_at DESC
        LIMIT 4
    ";
    
    $related_news = [];
    if ($news) {
        $stmt = $pdo->prepare($related_news_query);
        $stmt->execute([
            ':news_id' => $news['news_id'],
            ':category_id' => $news['news_category_id']
        ]);
        $related_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    header('Location: ' . SITE_URL . '/news');
    exit();
}

// Update view count
$update_view = $pdo->prepare("UPDATE news SET view_count = view_count + 1 WHERE news_id = ?");
$update_view->execute([$news['news_id']]);

// Get news tags
$tags_query = "
    SELECT t.tag_name, t.tag_slug 
    FROM news_tags t
    INNER JOIN news_tag_relations ntr ON t.news_tag_id = ntr.news_tag_id
    WHERE ntr.news_id = ?
";
$tags_stmt = $pdo->prepare($tags_query);
$tags_stmt->execute([$news['news_id']]);
$tags = $tags_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get related news (from same category, excluding current news)
$related_query = "
    SELECT n.news_id, n.title, n.slug, n.featured_image, n.published_at, n.excerpt
    FROM news n
    WHERE n.news_id != ? 
    AND n.news_category_id = ? 
    AND n.is_published = TRUE
    ORDER BY n.published_at DESC
    LIMIT 4
";
$related_stmt = $pdo->prepare($related_query);
$related_stmt->execute([$news['news_id'], $news['news_category_id']]);
$related_news = $related_stmt->fetchAll(PDO::FETCH_ASSOC);

// Set page title and breadcrumbs
$page_title = $news['title'];
$current_page = 'Tin Tức';
$breadcrumbs = [
    ['url' => SITE_URL, 'label' => 'Trang Chủ'],
    ['url' => SITE_URL . '/news.php', 'label' => 'Tin Tức'],
    ['url' => SITE_URL . '/news.php?category=' . $news['category_slug'], 'label' => $news['category_name']],
    ['url' => '#', 'label' => $news['title']]
];

// Include header
include __DIR__ . '/../includes/header.php';

// Format date
$publish_date = new DateTime($news['published_at']);
$formatted_date = $publish_date->format('d/m/Y H:i');
?>

<!-- Page Header -->
<?php include __DIR__ . '/../includes/components/page-header.php'; ?>

<!-- News Detail Section -->
<section class="news-detail-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-8">
                <article class="bg-white p-4 p-lg-5 rounded-3 shadow-sm">
                    <!-- Featured Image -->
                    <?php if (!empty($news['featured_image'])): ?>
                        <div class="news-featured-image mb-4">
                            <img src="<?php echo htmlspecialchars(ensureHttps($news['featured_image'])); ?>" 
                                 alt="<?php echo htmlspecialchars($news['title']); ?>" 
                                 class="img-fluid rounded-3 w-100">
                        </div>
                    <?php endif; ?>
                    
                    <!-- News Meta -->
                    <div class="news-meta d-flex flex-wrap align-items-center mb-3 text-muted small">
                        <div class="me-3">
                            <i class="far fa-calendar-alt me-1"></i> <?php echo $formatted_date; ?>
                        </div>
                        <div class="me-3">
                            <i class="far fa-folder me-1"></i> 
                            <a href="<?php echo SITE_URL; ?>/news?category=<?php echo $news['category_slug']; ?>" class="text-muted">
                                <?php echo htmlspecialchars($news['category_name']); ?>
                            </a>
                        </div>
                        <?php if (!empty($news['author_name'])): ?>
                            <div class="me-3">
                                <i class="far fa-user me-1"></i> 
                                <?php echo htmlspecialchars($news['author_name']); ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <i class="far fa-eye me-1"></i> 
                            <?php echo number_format($news['view_count'] + 1); ?> lượt xem
                        </div>
                    </div>
                    
                    <!-- Title -->
                    <div class="text-center mb-5">
                        <h1 class="h2 font-playfair fw-bold mb-3"><?php echo htmlspecialchars($news['title']); ?></h1>
                        <div class="d-flex justify-content-center gap-4 text-muted small mb-3">
                            <span><i class="far fa-calendar-alt me-1"></i> <?php echo date('d/m/Y', strtotime($news['published_at'])); ?></span>
                            <span><i class="far fa-user me-1"></i> <?php echo htmlspecialchars($news['author_name']); ?></span>
                            <span><i class="far fa-eye me-1"></i> <?php echo number_format($news['view_count']); ?> lượt xem</span>
                        </div>
                    </div>
                    
                    <!-- Excerpt -->
                    <?php if (!empty($news['excerpt'])): ?>
                        <div class="news-excerpt lead text-muted mb-4">
                            <?php echo nl2br(htmlspecialchars($news['excerpt'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Content -->
                    <div class="news-content mx-auto" style="max-width: 800px;">
                        <?php echo $news['content']; ?>
                    </div>
                    
                    <!-- Tags -->
                    <?php if (!empty($tags)): ?>
                        <div class="news-tags mt-5 pt-4 border-top">
                            <h6 class="d-inline-block me-2">Tags:</h6>
                            <div class="d-inline-flex flex-wrap" style="gap: 8px;">
                                <?php foreach ($tags as $tag): ?>
                                    <a href="<?php echo SITE_URL; ?>/news?tag=<?php echo urlencode($tag['tag_slug']); ?>" 
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                        <?php echo htmlspecialchars($tag['tag_name']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Share Buttons -->
                    <div class="news-share mt-5 pt-4 border-top text-center">
                        <h6 class="mb-3">Chia sẻ:</h6>
                        <div class="d-flex justify-content-center gap-3">
                        <?php 
                        $share_url = urlencode(SITE_URL . 'views/news-detail.php?slug=' . $slug);
                        $share_title = urlencode($news['title']);
                        $share_text = urlencode($news['excerpt']);
                        ?>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" 
                           target="_blank" class="btn btn-sm btn-outline-primary rounded-circle me-2" 
                           title="Chia sẻ lên Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo $share_url; ?>&text=<?php echo $share_title; ?>" 
                           target="_blank" class="btn btn-sm btn-outline-info rounded-circle me-2" 
                           title="Chia sẻ lên Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://zalo.me/share?url=<?php echo $share_url; ?>" 
                           target="_blank" class="btn btn-sm btn-outline-success rounded-circle me-2" 
                           title="Chia sẻ qua Zalo">
                            <i class="fas fa-comment-dots"></i>
                        </a>
                        <a href="mailto:?subject=<?php echo $share_title; ?>&body=<?php echo $share_url; ?>" 
                           class="btn btn-sm btn-outline-secondary rounded-circle" 
                           title="Chia sẻ qua Email">
                            <i class="far fa-envelope"></i>
                        </a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>

<?php 
// Include related news section if there are related news
if (!empty($related_news)) {
    $section_title = 'Tin tức liên quan';
    $section_subtitle = 'Các bài viết khác trong cùng danh mục';
    include __DIR__ . '/../includes/components/related-news-section.php';
}
?>

<style>
    /* News Detail Styles */
    .news-detail-section {
        background-color: #f9f9f9;
    }
    
    .news-detail {
        line-height: 1.8;
    }
    
    .news-featured-image {
        max-height: 500px;
        overflow: hidden;
        border-radius: 0.5rem;
    }
    
    .news-featured-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .news-featured-image:hover img {
        transform: scale(1.03);
    }
    
    .news-meta a {
        color: #6c757d;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .news-meta a:hover {
        color: var(--primary-gold);
    }
    
    .news-content {
        margin-top: 2rem;
    }
    
    .news-content img {
        max-width: 100%;
        height: auto;
        margin: 1.5rem 0;
        border-radius: 0.5rem;
    }
    
    .news-content p {
        margin-bottom: 1.5rem;
    }
    
    .news-content h2, 
    .news-content h3, 
    .news-content h4, 
    .news-content h5, 
    .news-content h6 {
        margin-top: 2rem;
        margin-bottom: 1rem;
        color: #333;
    }
    
    .news-content ul, 
    .news-content ol {
        margin-bottom: 1.5rem;
        padding-left: 1.5rem;
    }
    
    .news-content li {
        margin-bottom: 0.5rem;
    }
    
    .news-share .btn {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }
    
    /* Related News */
    .related-news .card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .related-news .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1) !important;
    }
    
    .news-thumbnail {
        overflow: hidden;
    }
    
    .news-thumbnail img {
        transition: transform 0.5s ease;
    }
    
    .news-thumbnail:hover img {
        transform: scale(1.05);
    }
    
    /* Responsive */
    @media (max-width: 767.98px) {
        .news-featured-image {
            max-height: 300px;
        }
        
        .news-content iframe {
            height: 250px !important;
        }
    }
</style>

<script>
// Update cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('News detail page loaded, checking updateCartCount function...');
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

<?php
// Include footer
include __DIR__ . '/../includes/footer.php';
?>
