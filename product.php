<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.slug = :slug
    LIMIT 1
");
$stmt->execute([':slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /shop.php');
    exit;
}

$stock = (int)$product['stock'];
$inStock = $stock > 0;
$pageTitle = e($product['name']) . ' | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error" style="margin-bottom:20px;">
                <?= e($_SESSION['flash_error']) ?>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="product-detail-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:40px; align-items:start;">
            <div class="product-detail-img">
                <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" style="width:100%; border-radius:12px;">
            </div>

            <div class="product-detail-info">
                <span class="product-cat"><?= e($product['category_name'] ?? 'Handcrafted') ?></span>
                <h1 style="font-family:var(--serif); color:var(--forest); margin:8px 0 14px;"><?= e($product['name']) ?></h1>

                <div class="price-row" style="font-size:1.35rem; margin-bottom:16px;">
                    <span class="price"><?= formatPrice((float)$product['price']) ?></span>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['price']): ?>
                        <span class="orig-price"><?= formatPrice((float)$product['original_price']) ?></span>
                    <?php endif; ?>
                </div>

                <p style="margin-bottom:18px;">
                    <?php if ($stock > 5): ?>
                        <span style="color:#2d6a4f; font-weight:600;">In Stock (<?= $stock ?> available)</span>
                    <?php elseif ($stock > 0): ?>
                        <span style="color:#b5651d; font-weight:600;">Low Stock — Only <?= $stock ?> left</span>
                    <?php else: ?>
                        <span style="color:#8b2635; font-weight:600;">Out of Stock</span>
                    <?php endif; ?>
                </p>

                <p style="line-height:1.7; margin-bottom:26px;"><?= nl2br(e($product['description'])) ?></p>

                <?php if ($inStock): ?>
                    <form method="POST" action="/cart.php" style="display:flex; gap:12px; align-items:center;">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" style="width:80px; padding:10px;">
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-outline" disabled style="opacity:0.55; cursor:not-allowed; padding:12px 28px;">
                        Out of Stock
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
