<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['cart'])) {
    header('Location: /cart.php');
    exit;
}

$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll();

$subtotal = 0.0;
foreach ($products as $p) {
    $subtotal += $p['price'] * $_SESSION['cart'][$p['id']];
}

$couponInput = strtoupper(trim($_POST['coupon_code'] ?? $_GET['coupon'] ?? ''));
$discount = ($couponInput === 'ART10') ? round($subtotal * 0.10, 2) : 0.0;
$shipping = ($subtotal - $discount) >= 999 ? 0.0 : 79.0;
$grandTotal = max(0, ($subtotal - $discount) + $shipping);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');

    if ($name === '' || $email === '' || $address === '') {
        $error = 'Please fill in your name, email, and delivery address.';
    } else {
        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, coupon_code, discount_amount, total_amount, status)
                VALUES (:uid, :name, :email, :addr, :coupon, :disc, :total, 'Confirmed')
            ");
            $orderStmt->execute([
                ':uid' => $_SESSION['user_id'] ?? null,
                ':name' => $name,
                ':email' => $email,
                ':addr' => $address,
                ':coupon' => $discount > 0 ? 'ART10' : null,
                ':disc' => $discount,
                ':total' => $grandTotal
            ]);
            $orderId = $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
                VALUES (:oid, :pid, :pname, :qty, :price)
            ");
            $stockStmt = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - :qty) WHERE id = :pid");

            foreach ($products as $p) {
                $qty = $_SESSION['cart'][$p['id']];
                $itemStmt->execute([
                    ':oid' => $orderId,
                    ':pid' => $p['id'],
                    ':pname' => $p['name'],
                    ':qty' => $qty,
                    ':price' => $p['price']
                ]);
                $stockStmt->execute([':qty' => $qty, ':pid' => $p['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            header('Location: /order-success.php?order_id=' . $orderId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Could not place order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="form-card" style="max-width:600px;">
            <h2 style="font-family:var(--serif); color:var(--forest); margin-bottom:16px;">Checkout</h2>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="alert">
                <div>Subtotal: <strong><?= formatPrice($subtotal) ?></strong></div>
                <?php if ($discount > 0): ?>
                    <div style="color:var(--terracotta);">Promo (ART10 - 10% OFF): <strong>-<?= formatPrice($discount) ?></strong></div>
                <?php endif; ?>
                <div>Shipping: <strong><?= $shipping === 0.0 ? 'FREE' : formatPrice($shipping) ?></strong></div>
                <div style="font-size:1.15rem; margin-top:6px;">Total Payable: <strong><?= formatPrice($grandTotal) ?></strong></div>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label>Promo Code (Try: ART10)</label>
                    <div style="display:flex; gap:8px;">
                        <input type="text" name="coupon_code" value="<?= e($couponInput) ?>" placeholder="ART10">
                        <button type="submit" name="apply_coupon" value="1" class="btn btn-outline">Apply</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="customer_name" value="<?= e($_SESSION['user_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="customer_email" value="<?= e($_SESSION['user_email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Shipping Address</label>
                    <textarea name="shipping_address" rows="3"></textarea>
                </div>
                <button type="submit" name="place_order" value="1" class="btn btn-primary" style="width:100%;">Place Order</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
