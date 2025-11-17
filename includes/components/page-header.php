<?php
/**
 * Page Header Component
 * Matches the style from products.php
 */
if (!isset($page_title)) {
    $page_title = 'Trang Chủ';
}
?>
<!-- Page Header -->
<section class="page-header bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center">
                <h1 class="font-playfair fw-bold"><?php echo htmlspecialchars($page_title); ?></h1>
                <nav aria-label="breadcrumb" class="d-flex justify-content-center">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>" class="text-gold">Trang Chủ</a></li>
                        <?php if (isset($current_page)): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($current_page); ?></li>
                        <?php endif; ?>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<style>
    .page-header {
        background: linear-gradient(rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.9)), url('demo/mockup/yensao.png') center/cover no-repeat;
    }
    
    .breadcrumb {
        background: transparent;
        padding: 0.5rem 0;
        justify-content: center;
    }
    
    .breadcrumb-item a {
        color: var(--text-muted);
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .breadcrumb-item a:hover {
        color: var(--primary-gold);
    }
    
    .breadcrumb-item.active {
        color: var(--primary-gold);
    }
</style>
