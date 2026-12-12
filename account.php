<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$userId = currentUserId();

// Customer cancels one item, or the whole order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $itemId = isset($_POST['item_id']) ? (int)$_POST['item_id'] : null;
    try {
        cancelOrderItems($pdo, $orderId, $itemId !== null ? [$itemId] : null, $userId);
        setFlash($itemId !== null
            ? "The item was cancelled from order #{$orderId}."
            : "Order #{$orderId} was cancelled.");
    } catch (PDOException $e) {
        error_log('Customer cancel error: ' . $e->getMessage());
        setFlash('Sorry, we could not cancel that right now. Please try again.', 'error');
    } catch (RuntimeException $e) {
        setFlash($e->getMessage(), 'error');
    }
    header('Location: /account.php');
    exit;
}

$pageTitle = 'My Account | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC, id DESC");
$stmt->execute([':uid' => $userId]);
$orders = $stmt->fetchAll();
$itemsByOrder = getOrderItems($pdo, array_column($orders, 'id'));
?>
<section class="section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <h2>Welcome, <?= e($_SESSION['user_name'] ?? '') ?></h2>
                <p style="color:var(--muted);"><?= e($_SESSION['user_email'] ?? '') ?></p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="/wishlist.php" class="btn btn-outline">Wishlist</a>
                <a href="/logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>

        <?php renderFlash(); ?>

        <h3 style="font-family:var(--serif); color:var(--forest); margin-bottom:14px;">Order History</h3>
        <?php if (empty($orders)): ?>
            <div class="alert">No orders yet.</div>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Order #</th><th>Date</th><th>Products</th><th>Status</th><th>Total</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o):
                        $oid = (int)$o['id'];
                        $canCancel = in_array($o['status'], CUSTOMER_CANCELLABLE_STATUSES, true);
                        $items = $itemsByOrder[$oid] ?? [];
                        $activeCount = count(array_filter($items, fn($i) => $i['status'] === 'Active'));
                    ?>
                        <tr style="vertical-align:top;">
                            <td>#<?= $oid ?></td>
                            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                            <td>
                                <ul class="order-item-list">
                                    <?php foreach ($items as $item): $cancelled = $item['status'] === 'Cancelled'; ?>
                                        <li class="<?= $cancelled ? 'item-cancelled' : '' ?>">
                                            <span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?>
                                                <small>(<?= formatPrice((float)$item['unit_price'] * (int)$item['quantity']) ?>)</small>
                                                <?php if ($cancelled): ?><em>Cancelled</em><?php endif; ?>
                                            </span>
                                            <?php if ($canCancel && !$cancelled && $activeCount > 1): ?>
                                                <form method="POST" onsubmit="return confirm(<?= e(json_encode('Cancel ' . $item['product_name'] . ' from this order?')) ?>);">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="order_id" value="<?= $oid ?>">
                                                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                                    <button type="submit" class="btn-link-danger">Cancel item</button>
                                                </form>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td><strong><?= e($o['status']) ?></strong></td>
                            <td>
                                <?= formatPrice((float)$o['total_amount']) ?>
                                <?php if ((float)$o['discount_amount'] > 0): ?>
                                    <br><small style="color:var(--muted);"><?= e($o['coupon_code'] ?? '') ?> −<?= formatPrice((float)$o['discount_amount']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($canCancel): ?>
                                    <form method="POST" onsubmit="return confirm('Cancel the whole order #<?= $oid ?>?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Cancel order</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="color:var(--muted); font-size:0.85rem; margin-top:10px;">Orders can be cancelled until they are shipped.</p>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
