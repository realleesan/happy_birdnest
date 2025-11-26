<?php
/**
 * Related News Section
 * 
 * @param array $related_news Mảng các bài viết liên quan
 * @param string $section_title Tiêu đề section (mặc định: 'Tin tức liên quan')
 * @param string $section_subtitle Mô tả section (tùy chọn)
 */
if (!isset($related_news) || empty($related_news)) {
    return; // Không hiển thị nếu không có bài viết liên quan
}
?>

<section class="related-news py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title font-playfair mb-3"><?= isset($section_title) ? htmlspecialchars($section_title) : 'Tin tức liên quan' ?></h2>
            <?php if (isset($section_subtitle) && !empty($section_subtitle)): ?>
                <p class="text-muted"><?= htmlspecialchars($section_subtitle) ?></p>
            <?php endif; ?>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php foreach ($related_news as $news): ?>
                <div class="col">
                    <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                        <?php if (!empty($news['featured_image'])): ?>
                            <div class="news-thumbnail" style="height: 180px; overflow: hidden;">
                                <a href="<?php echo SITE_URL; ?>/news/<?= $news['slug'] ?>">
                                    <img src="<?= htmlspecialchars(ensureHttps($news['featured_image'])) ?>" 
                                         alt="<?= htmlspecialchars($news['title']) ?>" 
                                         class="img-fluid w-100" style="height: 100%; object-fit: cover;">
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <div class="d-flex align-items-center text-muted small mb-2">
                                <span><i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($news['published_at'])) ?></span>
                                <span class="mx-2">•</span>
                                <span><i class="far fa-eye me-1"></i> <?= number_format($news['view_count']) ?></span>
                            </div>
                            
                            <h3 class="h5 card-title">
                                <a href="<?php echo SITE_URL; ?>/news/<?= $news['slug'] ?>" 
                                   class="text-dark text-decoration-none">
                                    <?= htmlspecialchars($news['title']) ?>
                                </a>
                            </h3>
                            
                            <?php if (!empty($news['excerpt'])): ?>
                                <p class="card-text text-muted small mt-2">
                                    <?= mb_substr(strip_tags($news['excerpt']), 0, 100) ?><?= (mb_strlen(strip_tags($news['excerpt'])) > 100 ? '...' : '') ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <a href="<?php echo SITE_URL; ?>/news/<?= $news['slug'] ?>" 
                                   class="btn btn-sm btn-outline-gold">
                                    Xem thêm <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
