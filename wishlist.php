<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)($_POST['product_id'] ?? 0);
    if ($productId > 0) {
        if (isset($_POST['remove'])) {
            $stmt = $pdo->prepare("DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid");
            $stmt->execute([':uid' => $userId, ':pid' => $productId]);
        } else {
            $stmt = $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:uid, :pid)");
            $stmt->execute([':uid' => $userId, ':pid' => $productId]);
        }
    }
    header('Location: /wishlist.php');
    exit;
}

$pageTitle = 'Your Wishlist | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->prepare("
    SELECT p.* FROM wishlists w
    JOIN products p ON w.product_id = p.id
    WHERE w.user_id = :uid ORDER BY w.created_at DESC
");
$stmt->execute([':uid' => $userId]);
$saved = $stmt->fetchAll();
?>

<section class="section">
    <div class="container">
        <div class="section-header-row"><h2>Saved Wishlist</h2></div>
        <?php if (empty($saved)): ?>
            <div class="alert">Your wishlist is empty. <a href="/shop.php" style="text-decoration:underline;">Browse crafts</a>.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($saved as $item): ?>
                    <article class="product-card">
                        <div class="product-thumb-wrap">
                            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
                            <?php if ((int)$item['stock'] <= 0): ?>
                                <span class="stock-badge">Out of Stock</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <a href="/product.php?slug=<?= e($item['slug']) ?>" class="product-name"><?= e($item['name']) ?></a>
                            <div class="product-bottom-row" style="margin-top:14px;">
                                <span class="price-sale"><?= formatPrice((float)$item['price']) ?></span>
                                <div style="display:flex; gap:6px;">
                                    <?php if ((int)$item['stock'] > 0): ?>
                                        <form method="POST" action="/cart.php">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="btn-cart-sm">Add</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn-cart-sm" disabled>Out of Stock</button>
                                    <?php endif; ?>
                                    <form method="POST" action="/wishlist.php">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="remove" value="1">
                                        <button type="submit" class="btn btn-outline" style="padding:6px 10px;">&times;</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
