<?php
$pageTitle = 'Shop All Crafts | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';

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
        <div class="section-header-row wrap gap-16">
            <div>
                <h2>Handcrafted Collection</h2>
                <p class="text-muted">Showing <?= count($products) ?> artisan pieces</p>
            </div>
            <form class="flex gap-10 wrap" method="GET" action="/shop.php">
                <input class="w-220" type="text" name="q" value="<?= e($search) ?>" placeholder="Search crafts...">
                <select class="w-200" name="category">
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
            <div class="alert">No items matched your filter. <a class="link-underline" href="/shop.php">View all products</a>.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $item): ?>
                    <?php partial('product-card', ['item' => $item]); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
