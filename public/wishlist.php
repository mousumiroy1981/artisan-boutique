<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$userId = currentUserId();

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
require_once __DIR__ . '/../includes/header.php';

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
            <div class="alert">Your wishlist is empty. <a class="link-underline" href="/shop.php">Browse crafts</a>.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($saved as $item): ?>
                    <?php partial('product-card', ['item' => $item, 'mode' => 'wishlist']); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
