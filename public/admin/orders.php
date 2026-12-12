<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $action = $_POST['action'] ?? 'status';

    try {
        if ($action === 'cancel_item') {
            cancelOrderItems($pdo, $orderId, [(int)($_POST['item_id'] ?? 0)]);
            setFlash("Item cancelled from order #{$orderId}; its stock was added back.");
        } else {
            $newStatus = trim($_POST['status'] ?? '');
            $current = $pdo->prepare("SELECT status FROM orders WHERE id = :id");
            $current->execute([':id' => $orderId]);
            $currentStatus = $current->fetchColumn();

            if ($currentStatus === false || !in_array($newStatus, ORDER_STATUSES, true)) {
                setFlash('Unknown order or status.', 'error');
            } elseif ($newStatus === $currentStatus) {
                setFlash("Order #{$orderId} is already {$newStatus}.");
            } elseif ($currentStatus === 'Cancelled') {
                // Stock was already returned; re-opening would need it taken out again
                setFlash("Order #{$orderId} is cancelled and cannot be re-opened. Ask the customer to place a new order.", 'error');
            } elseif ($newStatus === 'Cancelled') {
                cancelOrderItems($pdo, $orderId);
                setFlash("Order #{$orderId} cancelled; all its stock was added back.");
            } else {
                $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id")
                    ->execute([':status' => $newStatus, ':id' => $orderId]);
                setFlash("Order #{$orderId} marked {$newStatus}.");
            }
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
$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC, id DESC")->fetchAll();
$itemsByOrder = getOrderItems($pdo, array_column($orders, 'id'));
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
