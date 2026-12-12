<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $action = $_POST['action'] ?? 'status';

    try {
        if ($action === 'cancel_item') {
            orderService()->cancel($orderId, [(int)($_POST['item_id'] ?? 0)]);
            setFlash("Item cancelled from order #{$orderId}; its stock was added back.");
        } else {
            setFlash(orderService()->changeStatus($orderId, trim($_POST['status'] ?? '')));
        }
    } catch (PDOException $e) {
        error_log('Admin order update error: ' . $e->getMessage());
        setFlash('Could not update the order. Please try again.', 'error');
    } catch (RuntimeException $e) {
        setFlash($e->getMessage(), 'error');
    }
    header('Location: /admin/orders.php');
    exit;
}

$pageTitle = 'Manage Orders | Admin';
require_once __DIR__ . '/../../includes/header.php';
$orders = orderRepo()->all();
$itemsByOrder = orderRepo()->itemsByOrder(array_column($orders, 'id'));
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Manage Orders</h2>
            <a href="/admin/index.php" class="btn btn-outline">&larr; Dashboard</a>
        </div>
        <table class="data-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Address</th><th>Products</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o):
                    $oid = (int)$o['id'];
                    $isCancelled = $o['status'] === 'Cancelled';
                    $items = $itemsByOrder[$oid] ?? [];
                    $activeCount = count(array_filter($items, fn($i) => $i['status'] === 'Active'));
                ?>
                    <tr class="align-top">
                        <td>#<?= $oid ?><br><small class="text-muted"><?= date('M j, Y', strtotime($o['created_at'])) ?></small></td>
                        <td><strong><?= e($o['customer_name']) ?></strong><br><small><?= e($o['customer_email']) ?></small></td>
                        <td><?= nl2br(e($o['shipping_address'])) ?></td>
                        <td>
                            <ul class="order-item-list">
                                <?php foreach ($items as $item): $cancelled = $item['status'] === 'Cancelled'; ?>
                                    <li class="<?= $cancelled ? 'item-cancelled' : '' ?>">
                                        <span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?>
                                            <small>@ <?= formatPrice((float)$item['unit_price']) ?></small>
                                            <?php if ($cancelled): ?><em>Cancelled</em><?php endif; ?>
                                        </span>
                                        <?php if (!$isCancelled && !$cancelled && $activeCount > 1): ?>
                                            <form method="POST" onsubmit="return confirm('Cancel this item and return it to stock?');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="cancel_item">
                                                <input type="hidden" name="order_id" value="<?= $oid ?>">
                                                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                                <button type="submit" class="btn-link-danger">Cancel item</button>
                                            </form>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td>
                            <?= formatPrice((float)$o['total_amount']) ?>
                            <?php if ((float)$o['discount_amount'] > 0): ?>
                                <br><small class="text-muted"><?= e($o['coupon_code'] ?? '') ?> −<?= formatPrice((float)$o['discount_amount']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isCancelled): ?>
                                <strong class="text-danger">Cancelled</strong>
                            <?php else: ?>
                                <form class="flex gap-8" method="POST" onsubmit="return this.status.value !== 'Cancelled' || confirm('Cancel the whole order #<?= $oid ?> and return all items to stock?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="order_id" value="<?= $oid ?>">
                                    <select name="status">
                                        <?php foreach (ORDER_STATUSES as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
