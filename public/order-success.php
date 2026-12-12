<?php
$pageTitle = 'Order Confirmed | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';
$orderId = (int)($_GET['order_id'] ?? 0);
?>
<section class="section">
    <div class="container">
        <div class="form-card text-center">
            <div class="success-icon">🎉</div>
            <h1 class="heading-serif mb-12">Order #<?= $orderId ?> Confirmed!</h1>
            <p class="text-muted mb-24">Thank you for supporting independent artisans. Your handcrafted pieces are being carefully packed.</p>
            <a href="/shop.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
