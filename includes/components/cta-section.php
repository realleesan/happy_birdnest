<?php
/**
 * CTA Section Component
 * Matches the style from products.php
 */
if (!isset($cta_title)) {
    $cta_title = 'Không tìm thấy sản phẩm phù hợp?';
    $cta_description = 'Liên hệ ngay với chúng tôi để được tư vấn sản phẩm phù hợp nhất với nhu cầu của bạn.';
    $cta_button = 'Liên Hệ Ngay';
    $cta_link = 'contact.php';
}
?>
<!-- Call to Action -->
<section class="cta-section bg-light py-5">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <h3 class="font-playfair mb-4"><?php echo htmlspecialchars($cta_title); ?></h3>
                <?php if (isset($cta_description)): ?>
                    <p class="mb-4"><?php echo htmlspecialchars($cta_description); ?></p>
                <?php endif; ?>
                <?php 
                require_once __DIR__ . '/../config.php';
                $cta_url = $cta_link ?? 'contact';
                if (!preg_match('/^https?:\/\//', $cta_url) && !preg_match('/^\//', $cta_url)) {
                    $cta_url = SITE_URL . '/' . $cta_url;
                }
                ?>
                <a href="<?php echo $cta_url; ?>" class="btn btn-gold btn-lg">
                    <?php echo $cta_button ?? 'Liên Hệ Ngay'; ?>
                </a>
            </div>
        </div>
    </div>
</section>
