<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id = :id");
        $stmt->execute([':id' => $productId]);
        $prod = $stmt->fetch();

        $available = (int)($prod['stock'] ?? 0);
        if (!$prod || $available <= 0) {
            $_SESSION['flash_error'] = 'Sorry, this item is currently out of stock.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/shop.php'));
            exit;
        }

        $currentInCart = (int)($_SESSION['cart'][$productId] ?? 0);
        $newQty = min($currentInCart + $qty, $available);
        $_SESSION['cart'][$productId] = $newQty;

        if ($currentInCart + $qty > $available) {
            $_SESSION['flash_error'] = "Only {$available} unit(s) of {$prod['name']} are available. Cart updated to maximum stock.";
        }
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'update' && $productId > 0) {
        $qty = (int)($_POST['quantity'] ?? 0);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $stmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = :id");
            $stmt->execute([':id' => $productId]);
            $prod = $stmt->fetch();
            $available = (int)($prod['stock'] ?? 0);

            if (!$prod || $available <= 0) {
                unset($_SESSION['cart'][$productId]);
                $_SESSION['flash_error'] = 'An item in your cart went out of stock and was removed.';
            } else {
                $_SESSION['cart'][$productId] = min($qty, $available);
                if ($qty > $available) {
                    $_SESSION['flash_error'] = "Adjusted {$prod['name']} to maximum available stock ({$available}).";
                }
            }
        }
        header('Location: /cart.php');
        exit;
    }

    if ($action === 'remove' && $productId > 0) {
        unset($_SESSION['cart'][$productId]);
        header('Location: /cart.php');
        exit;
    }
}

// Re-sync session cart against live database stock on page load
$cartItems = [];
$subtotal = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $dbProducts = [];
    foreach ($stmt->fetchAll() as $row) {
        $dbProducts[(int)$row['id']] = $row;
    }

    foreach ($_SESSION['cart'] as $id => $qty) {
        $id = (int)$id;
        if (!isset($dbProducts[$id]) || (int)$dbProducts[$id]['stock'] <= 0) {
            unset($_SESSION['cart'][$id]);
            $_SESSION['flash_error'] = 'One or more out-of-stock items were removed from your cart.';
            continue;
        }
        $maxStock = (int)$dbProducts[$id]['stock'];
        if ($qty > $maxStock) {
            $qty = $maxStock;
            $_SESSION['cart'][$id] = $qty;
        }
        $lineTotal = (float)$dbProducts[$id]['price'] * $qty;
        $subtotal += $lineTotal;
        $cartItems[] = [
            'product' => $dbProducts[$id],
            'qty' => $qty,
            'line_total' => $lineTotal,
        ];
    }
}

$pageTitle = 'Shopping Cart | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <h2>Your Shopping Cart</h2>

        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error" style="margin:16px 0;">
                <?= e($_SESSION['flash_error']) ?>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <p style="margin:24px 0;">Your cart is empty.</p>
            <a href="/shop.php" class="btn btn-primary">Explore Collection</a>
        <?php else: ?>
            <table class="data-table" style="margin-top:20px;">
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
                                <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <input type="number" name="quantity" value="<?= (int)$entry['qty'] ?>" min="1" max="<?= (int)$p['stock'] ?>" style="width:65px; padding:6px;">
                                    <button type="submit" class="btn btn-outline" style="padding:6px 10px;">Update</button>
                                </form>
                            </td>
                            <td><?= formatPrice($entry['line_total']) ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-outline" style="padding:6px 10px;">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top:24px; text-align:right;">
                <p style="font-size:1.2rem; font-weight:600; margin-bottom:14px;">Subtotal: <?= formatPrice($subtotal) ?></p>
                <a href="/checkout.php" class="btn btn-primary">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
