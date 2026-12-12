<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Admin Dashboard | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';

$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row" style="flex-wrap:wrap; gap:12px;">
            <h2>Store Administration</h2>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="/admin/products.php" class="btn btn-primary">Manage Products</a>
                <a href="/admin/categories.php" class="btn btn-outline">Manage Categories</a>
                <a href="/admin/orders.php" class="btn btn-outline">Manage Orders</a>
                <a href="/admin/chatbot.php" class="btn btn-outline">Manage Chatbot</a>
                <a href="/admin/users.php" class="btn btn-outline">Manage Users</a>
            </div>
        </div>
        <div class="product-grid">
            <div class="form-card" style="max-width:none; text-align:center;">
                <div style="color:var(--muted); font-size:0.85rem;">TOTAL PRODUCTS</div>
                <div style="font-family:var(--serif); font-size:2.6rem; color:var(--forest);"><?= (int)$productCount ?></div>
            </div>
            <div class="form-card" style="max-width:none; text-align:center;">
                <div style="color:var(--muted); font-size:0.85rem;">TOTAL ORDERS</div>
                <div style="font-family:var(--serif); font-size:2.6rem; color:var(--forest);"><?= (int)$orderCount ?></div>
            </div>
            <div class="form-card" style="max-width:none; text-align:center;">
                <div style="color:var(--muted); font-size:0.85rem;">GROSS REVENUE</div>
                <div style="font-family:var(--serif); font-size:2.6rem; color:var(--terracotta);"><?= formatPrice((float)$revenue) ?></div>
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
