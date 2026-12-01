<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pageTitle = 'My Account | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC");
$stmt->execute([':uid' => $_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <h2>Welcome, <?= e($_SESSION['user_name']) ?></h2>
                <p style="color:var(--muted);"><?= e($_SESSION['user_email']) ?></p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/wishlist.php" class="btn btn-outline">Wishlist</a>
                <a href="/logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>
        <h3 style="font-family:var(--serif); color:var(--forest); margin-bottom:14px;">Order History</h3>
        <?php if (empty($orders)): ?>
            <div class="alert">No orders yet.</div>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= (int)$o['id'] ?></td>
                            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                            <td><strong><?= e($o['status']) ?></strong></td>
                            <td><?= formatPrice((float)$o['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
