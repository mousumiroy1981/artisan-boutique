<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + $qty;
    } elseif ($action === 'update' && isset($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = $qty;
            }
        }
    } elseif ($action === 'remove' && $productId > 0) {
        unset($_SESSION['cart'][$productId]);
    }
    header('Location: /cart.php');
    exit;
}

$pageTitle = 'Shopping Cart | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';

$cartItems = [];
$subtotal = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $product) {
        $qty = $_SESSION['cart'][$product['id']];
        $lineTotal = $product['price'] * $qty;
        $subtotal += $lineTotal;
        $cartItems[] = [
            'product' => $product,
            'qty' => $qty,
            'line_total' => $lineTotal
        ];
    }
}
?>

<section class="section">
    <div class="container">
        <div class="section-header-row">
            <h2>Your Shopping Cart</h2>
        </div>

        <?php if (empty($cartItems)): ?>
            <div class="alert">Your cart is empty. <a href="/shop.php" style="text-decoration:underline;">Explore handmade crafts</a>.</div>
        <?php else: ?>
            <div class="alert">
                <?= $subtotal >= 999
                    ? '🎉 Congratulations! Your order qualifies for <strong>FREE Shipping</strong>. Apply code <strong>ART10</strong> at checkout for 10% OFF!'
                    : 'Add <strong>' . formatPrice(999 - $subtotal) . '</strong> more to unlock FREE Shipping!' ?>
            </div>

            <form method="POST" action="/cart.php">
                <input type="hidden" name="action" value="update">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $row): ?>
                            <tr>
                                <td><strong><?= e($row['product']['name']) ?></strong></td>
                                <td><?= formatPrice((float)$row['product']['price']) ?></td>
                                <td style="width:110px;">
                                    <input type="number" name="quantities[<?= (int)$row['product']['id'] ?>]" value="<?= (int)$row['qty'] ?>" min="0" max="<?= (int)$row['product']['stock'] ?>">
                                </td>
                                <td><strong><?= formatPrice($row['line_total']) ?></strong></td>
                                <td>
                                    <button type="submit" name="action" value="remove" onclick="this.form.product_id.value=<?= (int)$row['product']['id'] ?>" class="btn btn-outline" style="padding:6px 12px;">Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <input type="hidden" name="product_id" value="">

                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:24px; flex-wrap:wrap; gap:16px;">
                    <button type="submit" class="btn btn-outline">Update Cart</button>
                    <div style="text-align:right;">
                        <div style="font-size:1.3rem; margin-bottom:12px;">Subtotal: <strong><?= formatPrice($subtotal) ?></strong></div>
                        <a href="/checkout.php" class="btn btn-primary">Proceed to Checkout &rarr;</a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
