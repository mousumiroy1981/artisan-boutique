<?php
$pageTitle = 'Artisan & Co. | Handmade with Love';
require_once __DIR__ . '/../includes/header.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$featured = $pdo->query("SELECT * FROM products WHERE is_featured = 1 ORDER BY id ASC LIMIT 4")->fetchAll();
?>

<!-- Warm Craft Split Hero -->
<section class="craft-hero">
    <div class="container hero-grid">
        <div class="hero-content">
            <div class="hero-script">Handmade with Love ♡</div>
            <h1>Art &amp; Craft</h1>
            <p class="hero-subtitle">Turn Your Ideas into Art</p>
            <a href="/shop.php" class="btn-pill-green btn-hero">Shop Now &rarr;</a>
        </div>
        <div class="hero-collage">
            <img src="https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?auto=format&fit=crop&w=600&q=80" alt="Hand Painted Mug">
            <img src="https://images.unsplash.com/photo-1513519245088-0e12902e5a38?auto=format&fit=crop&w=600&q=80" alt="Resin Flower Art">
            <img src="https://images.unsplash.com/photo-1559454403-b8fb88521f11?auto=format&fit=crop&w=600&q=80" alt="Crochet Teddy Bear">
        </div>
    </div>
</section>

<!-- 4-Column Trust Strip -->
<section class="trust-strip">
    <div class="container trust-grid">
        <div class="trust-item">
            <div class="trust-icon">🚚</div>
            <div><strong>Free Shipping</strong><span>Above <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?></span></div>
        </div>
        <div class="trust-item">
            <div class="trust-icon">🛡️</div>
            <div><strong>Secure Payments</strong><span>100% Safe</span></div>
        </div>
        <div class="trust-item">
            <div class="trust-icon">🎁</div>
            <div><strong>Beautiful Packaging</strong><span>For Every Order</span></div>
        </div>
        <div class="trust-item">
            <div class="trust-icon">🎧</div>
            <div><strong>24/7 Support</strong><span>We're Here to Help</span></div>
        </div>
    </div>
</section>

<!-- Shop by Category -->
<section class="section pb-16">
    <div class="container">
        <h2 class="section-title-center">Shop by Category</h2>
        <div class="category-row">
            <?php foreach ($categories as $cat): ?>
                <a href="/shop.php?category=<?= e($cat['slug']) ?>" class="cat-card">
                    <img src="<?= e($cat['image_url']) ?>" alt="<?= e($cat['name']) ?>">
                    <span><?= e($cat['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Featured Products</h2>
            <a class="fw-600 text-forest" href="/shop.php">View All Products &rarr;</a>
        </div>

        <div class="product-grid">
            <?php foreach ($featured as $item): ?>
                <?php partial('product-card', ['item' => $item]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
