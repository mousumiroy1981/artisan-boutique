<?php
require_once __DIR__ . '/../includes/bootstrap.php';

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
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="product-detail-grid">
            <div class="product-detail-img">
                <img class="w-full rounded-12" src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
            </div>

            <div class="product-detail-info">
                <span class="product-cat"><?= e($product['category_name'] ?? 'Handcrafted') ?></span>
                <h1 class="heading-serif product-title"><?= e($product['name']) ?></h1>

                <div class="price-row price-row-lg">
                    <span class="price"><?= formatPrice((float)$product['price']) ?></span>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['price']): ?>
                        <span class="orig-price"><?= formatPrice((float)$product['original_price']) ?></span>
                    <?php endif; ?>
                </div>

                <p class="mb-18">
                    <?php if ($stock > LOW_STOCK_LEVEL): ?>
                        <span class="text-success fw-600">In Stock (<?= $stock ?> available)</span>
                    <?php elseif ($stock > 0): ?>
                        <span class="text-warning fw-600">Low Stock — Only <?= $stock ?> left</span>
                    <?php else: ?>
                        <span class="text-danger fw-600">Out of Stock</span>
                    <?php endif; ?>
                </p>

                <p class="product-desc"><?= nl2br(e($product['description'])) ?></p>

                <?php if ($inStock): ?>
                    <form class="flex gap-12 items-center" method="POST" action="/cart.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <input class="qty-input" type="number" name="quantity" value="1" min="1" max="<?= $stock ?>">
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-unavailable" disabled>
                        Out of Stock
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
