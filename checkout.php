<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['cart'])) {
    header('Location: /cart.php');
    exit;
}

$ids = array_map('intval', array_keys($_SESSION['cart']));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);

$cartItems = [];
$subtotal = 0.0;
foreach ($stmt->fetchAll() as $row) {
    $id = (int)$row['id'];
    $qty = (int)($_SESSION['cart'][$id] ?? 0);
    if ((int)$row['stock'] <= 0 || $qty <= 0) {
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash_error'] = "{$row['name']} is out of stock and was removed from your cart.";
        header('Location: /cart.php');
        exit;
    }
    $qty = min($qty, (int)$row['stock']);
    $lineTotal = (float)$row['price'] * $qty;
    $subtotal += $lineTotal;
    $cartItems[] = [
        'id' => $id,
        'name' => $row['name'],
        'price' => (float)$row['price'],
        'qty' => $qty,
        'line_total' => $lineTotal,
    ];
}

$error = '';
$discount = 0.0;
$promoCode = trim($_POST['promo_code'] ?? '');
if (strcasecmp($promoCode, 'ART10') === 0) {
    $discount = round($subtotal * 0.10, 2);
}
$total = max(0, $subtotal - $discount);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $shippingAddress = trim($_POST['shipping_address'] ?? '');

    if ($customerName === '' || $customerEmail === '' || $shippingAddress === '') {
        $error = 'Please fill in all required shipping fields.';
    } else {
        $pdo->beginTransaction();
        try {
            // 1. Re-verify stock inside transaction & deduct inventory
            foreach ($cartItems as $item) {
                $lockStmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = :id FOR UPDATE");
                $lockStmt->execute([':id' => $item['id']]);
                $liveProd = $lockStmt->fetch();

                if (!$liveProd || (int)$liveProd['stock'] < $item['qty']) {
                    throw new Exception("Sorry, {$item['name']} does not have enough stock remaining.");
                }

                $deductStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");
                $deductStmt->execute([
                    ':qty' => $item['qty'],
                    ':id'  => $item['id'],
                ]);
            }

            // 2. Insert order record
            $userId = $_SESSION['user']['id'] ?? null;
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, total_amount, status)
                VALUES (:uid, :name, :email, :addr, :total, 'pending')
            ");
            $orderStmt->execute([
                ':uid'   => $userId,
                ':name'  => $customerName,
                ':email' => $customerEmail,
                ':addr'  => $shippingAddress,
                ':total' => $total,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            // 3. Insert order line items
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (:oid, :pid, :qty, :price)
            ");
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $item['id'],
                    ':qty'   => $item['qty'],
                    ':price' => $item['price'],
                ]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            header("Location: /order-success.php?id={$orderId}");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout | Artisan & Co.';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <h2>Checkout</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="margin:16px 0;"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form-card" style="max-width:600px; margin-top:20px;">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="customer_name" value="<?= e($_SESSION['user']['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="customer_email" value="<?= e($_SESSION['user']['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Shipping Address</label>
                <textarea name="shipping_address" rows="3" required></textarea>
            </div>
            <div class="form-group">
                <label>Promo Code (Optional — try ART10)</label>
                <input type="text" name="promo_code" value="<?= e($promoCode) ?>">
            </div>

            <div style="margin:18px 0; padding-top:14px; border-top:1px solid #e5e0d8;">
                <p>Subtotal: <strong><?= formatPrice($subtotal) ?></strong></p>
                <?php if ($discount > 0): ?>
                    <p style="color:#2d6a4f;">Promo Discount (10%): <strong>-<?= formatPrice($discount) ?></strong></p>
                <?php endif; ?>
                <p style="font-size:1.2rem; margin-top:6px;">Total Payable: <strong><?= formatPrice($total) ?></strong></p>
            </div>

            <button type="submit" name="place_order" value="1" class="btn btn-primary" style="width:100%;">Place Order</button>
        </form>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
