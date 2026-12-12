<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$cart = cart();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($productId > 0) {
        if ($action === 'add') {
            try {
                $warning = $cart->add($productId, (int)($_POST['quantity'] ?? 1));
            } catch (RuntimeException $e) {
                setFlash($e->getMessage(), 'error');
                redirectBack('/shop.php');
            }
        } elseif ($action === 'update') {
            $warning = $cart->update($productId, (int)($_POST['quantity'] ?? 0));
        } elseif ($action === 'remove') {
            $cart->remove($productId);
        }
        if (!empty($warning)) {
            setFlash($warning, 'error');
        }
    }
    header('Location: /cart.php');
    exit;
}

// Check the cart against current stock on every page load
$result = $cart->lines();
$cartItems = $result['lines'];
$subtotal = $result['subtotal'];
if ($result['removed']) {
    setFlash('One or more out-of-stock items were removed from your cart.', 'error');
}

$pageTitle = 'Shopping Cart | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <h2>Your Shopping Cart</h2>

        <?php if (empty($cartItems)): ?>
            <p class="my-24">Your cart is empty.</p>
            <a href="/shop.php" class="btn btn-primary">Explore Collection</a>
        <?php else: ?>
            <table class="data-table mt-20">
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
                    <?php foreach ($cartItems as $entry): $p = $entry['product']; ?>
                        <tr>
                            <td><?= e($p['name']) ?></td>
                            <td><?= formatPrice((float)$p['price']) ?></td>
                            <td>
                                <form class="flex gap-6 items-center" method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <input class="qty-input-sm" type="number" name="quantity" value="<?= (int)$entry['qty'] ?>" min="1" max="<?= (int)$p['stock'] ?>">
                                    <button type="submit" class="btn btn-outline btn-xs">Update</button>
                                </form>
                            </td>
                            <td><?= formatPrice($entry['line_total']) ?></td>
                            <td>
                                <form method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-xs">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="mt-24 text-right">
                <p class="text-lg fw-600 mb-14">Subtotal: <?= formatPrice($subtotal) ?></p>
                <a href="/checkout.php" class="btn btn-primary">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
