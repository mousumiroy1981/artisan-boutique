<?php
$pageTitle = 'Order Confirmed | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
$orderId = (int)($_GET['order_id'] ?? 0);
?>
<section class="section">
    <div class="container">
        <div class="form-card" style="text-align:center;">
            <div style="font-size:2.4rem; margin-bottom:8px;">🎉</div>
            <h1 style="font-family:var(--serif); color:var(--forest); margin-bottom:12px;">Order #<?= $orderId ?> Confirmed!</h1>
            <p style="color:var(--muted); margin-bottom:24px;">Thank you for supporting independent artisans. Your handcrafted pieces are being carefully packed.</p>
            <a href="/shop.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
