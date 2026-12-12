<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

$pageTitle = 'Admin Dashboard | Artisan & Co.';
require_once __DIR__ . '/../../includes/header.php';

$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row wrap gap-12">
            <h2>Store Administration</h2>
            <div class="flex gap-10 wrap">
                <a href="/admin/products.php" class="btn btn-primary">Manage Products</a>
                <a href="/admin/categories.php" class="btn btn-outline">Manage Categories</a>
                <a href="/admin/orders.php" class="btn btn-outline">Manage Orders</a>
                <a href="/admin/chatbot.php" class="btn btn-outline">Manage Chatbot</a>
                <a href="/admin/users.php" class="btn btn-outline">Manage Users</a>
            </div>
        </div>
        <div class="product-grid">
            <div class="form-card card-wide text-center">
                <div class="text-muted text-sm">TOTAL PRODUCTS</div>
                <div class="stat-number"><?= (int)$productCount ?></div>
            </div>
            <div class="form-card card-wide text-center">
                <div class="text-muted text-sm">TOTAL ORDERS</div>
                <div class="stat-number"><?= (int)$orderCount ?></div>
            </div>
            <div class="form-card card-wide text-center">
                <div class="text-muted text-sm">GROSS REVENUE</div>
                <div class="stat-number text-accent"><?= formatPrice((float)$revenue) ?></div>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
