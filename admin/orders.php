<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
    $stmt->execute([':status' => trim($_POST['status'] ?? 'Confirmed'), ':id' => (int)($_POST['order_id'] ?? 0)]);
    header('Location: /admin/orders.php');
    exit;
}

$pageTitle = 'Manage Orders | Admin';
require_once __DIR__ . '/../includes/header.php';
$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Manage Orders</h2>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>
        <table class="data-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Address</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td><strong><?= e($o['customer_name']) ?></strong><br><small><?= e($o['customer_email']) ?></small></td>
                        <td><?= e($o['shipping_address']) ?></td>
                        <td><?= formatPrice((float)$o['total_amount']) ?></td>
                        <td>
                            <form method="POST" style="display:flex; gap:8px;">
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <select name="status">
                                    <?php foreach (['Confirmed', 'Packed', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary" style="padding:6px 12px;">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
