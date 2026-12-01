<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.slug = :slug
");
$stmt->execute([':slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /shop.php');
    exit;
}

$pageTitle = $product['name'] . ' | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:44px; align-items:start;">
        <div>
            <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" style="width:100%; border-radius:14px; border:1px solid var(--border);">
        </div>
        <div>
            <div style="color:var(--terracotta); font-weight:600; font-size:0.85rem; margin-bottom:6px;">
                <?= e($product['category_name'] ?? 'Handcrafted') ?>
            </div>
            <h1 style="font-family:var(--serif); font-size:2.6rem; color:var(--forest); margin-bottom:8px;">
                <?= e($product['name']) ?>
            </h1>
            <div class="product-rating" style="font-size:0.95rem; margin-bottom:16px;">
                <span>★ <?= number_format((float)$product['rating'], 1) ?></span> (<?= (int)$product['reviews_count'] ?> verified reviews)
            </div>
            <div style="margin-bottom:20px;">
                <span class="price-sale" style="font-size:1.6rem;"><?= formatPrice((float)$product['price']) ?></span>
                <?php if (!empty($product['original_price'])): ?>
                    <span class="price-mrp" style="font-size:1.05rem;"><?= formatPrice((float)$product['original_price']) ?></span>
                <?php endif; ?>
            </div>
            <p style="margin-bottom:22px; color:var(--text);">
                <?= nl2br(e($product['description'])) ?>
            </p>
            <p style="font-size:0.9rem; color:var(--muted); margin-bottom:24px;">
                Availability: <strong><?= $product['stock'] > 0 ? $product['stock'] . ' pieces ready to ship' : 'Sold Out' ?></strong>
            </p>

            <?php if ($product['stock'] > 0): ?>
                <form method="POST" action="/cart.php" style="display:flex; gap:12px; align-items:center; margin-bottom:14px;">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input type="number" name="quantity" value="1" min="1" max="<?= (int)$product['stock'] ?>" style="width:84px;">
                    <button type="submit" class="btn btn-primary">🛒 Add to Cart</button>
                </form>
            <?php endif; ?>

            <form method="POST" action="/wishlist.php">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <button type="submit" class="btn btn-outline">&hearts; Save to Wishlist</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
