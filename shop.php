<?php
$pageTitle = 'Shop All Crafts | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['q'] ?? '');
$catSlug = trim($_GET['category'] ?? '');

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($search !== '') {
    // Case-insensitive search (the database compares text case-sensitively).
    // Each placeholder may be used only once (native prepared statements).
    $like = '%' . mb_strtolower($search, 'UTF-8') . '%';
    $sql .= " AND (LOWER(p.name) LIKE :q_name OR LOWER(p.description) LIKE :q_desc)";
    $params[':q_name'] = $like;
    $params[':q_desc'] = $like;
}
if ($catSlug !== '') {
    $sql .= " AND c.slug = :slug";
    $params[':slug'] = $catSlug;
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <div class="section-header-row" style="flex-wrap:wrap; gap:16px;">
            <div>
                <h2>Handcrafted Collection</h2>
                <p style="color:var(--muted);">Showing <?= count($products) ?> artisan pieces</p>
            </div>
            <form method="GET" action="/shop.php" style="display:flex; gap:10px; flex-wrap:wrap;">
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search crafts..." style="width:220px;">
                <select name="category" style="width:200px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat['slug']) ?>" <?= $catSlug === $cat['slug'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <?php if (empty($products)): ?>
            <div class="alert">No items matched your filter. <a href="/shop.php" style="text-decoration:underline;">View all products</a>.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $item): ?>
                    <article class="product-card">
                        <div class="product-thumb-wrap">
                            <a href="/product.php?slug=<?= e($item['slug']) ?>">
                                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
                            </a>
                            <?php if ((int)$item['stock'] <= 0): ?>
                                <span class="stock-badge">Out of Stock</span>
                            <?php endif; ?>
                            <form method="POST" action="/wishlist.php">
                                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="wishlist-float-btn" title="Save to Wishlist">&hearts;</button>
                            </form>
                        </div>
                        <div class="product-info">
                            <a href="/product.php?slug=<?= e($item['slug']) ?>" class="product-name"><?= e($item['name']) ?></a>
                            <div class="product-rating">
                                <span>★ <?= number_format((float)$item['rating'], 1) ?></span> (<?= (int)$item['reviews_count'] ?> reviews)
                            </div>
                            <div class="product-bottom-row">
                                <div>
                                    <span class="price-sale"><?= formatPrice((float)$item['price']) ?></span>
                                    <?php if (!empty($item['original_price'])): ?>
                                        <span class="price-mrp"><?= formatPrice((float)$item['original_price']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ((int)$item['stock'] > 0): ?>
                                    <form method="POST" action="/cart.php">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                        <button type="submit" class="btn-cart-sm">🛒 Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn-cart-sm" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
