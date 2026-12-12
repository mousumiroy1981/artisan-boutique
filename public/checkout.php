<?php
require_once __DIR__ . '/../includes/bootstrap.php';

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
        setFlash("{$row['name']} is out of stock and was removed from your cart.", 'error');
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

if (empty($cartItems)) {
    header('Location: /cart.php');
    exit;
}

$error = '';
$promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));
[$discount, $appliedCoupon] = couponDiscount($subtotal, $promoCode);
if ($promoCode !== '' && $appliedCoupon === null && isset($_POST['apply_coupon'])) {
    $error = 'Sorry, that promo code is not valid.';
}
$total = max(0, $subtotal - $discount);

// Keep what the customer typed when the page reloads (e.g. after Apply);
// otherwise pre-fill from the signed-in account.
$customerName = trim($_POST['customer_name'] ?? ($_SESSION['user_name'] ?? ''));
$customerEmail = trim($_POST['customer_email'] ?? ($_SESSION['user_email'] ?? ''));
$shippingAddress = trim($_POST['shipping_address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if ($customerName === '' || $customerEmail === '' || $shippingAddress === '') {
        $error = 'Please fill in all required shipping fields.';
    } elseif (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo->beginTransaction();
        try {
            // 1. Re-verify stock inside transaction & deduct inventory
            foreach ($cartItems as $item) {
                $lockStmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = :id FOR UPDATE");
                $lockStmt->execute([':id' => $item['id']]);
                $liveProd = $lockStmt->fetch();

                if (!$liveProd || (int)$liveProd['stock'] < $item['qty']) {
                    throw new RuntimeException("Sorry, {$item['name']} does not have enough stock remaining.");
                }

                $deductStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");
                $deductStmt->execute([
                    ':qty' => $item['qty'],
                    ':id'  => $item['id'],
                ]);
            }

            // 2. Insert order record
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, coupon_code, discount_amount, total_amount, status)
                VALUES (:uid, :name, :email, :addr, :coupon, :disc, :total, 'Confirmed')
            ");
            $orderStmt->execute([
                ':uid'    => currentUserId(),
                ':name'   => $customerName,
                ':email'  => $customerEmail,
                ':addr'   => $shippingAddress,
                ':coupon' => $appliedCoupon,
                ':disc'   => $discount,
                ':total'  => $total,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            // 3. Insert order line items (name and price are stored so the
            //    order stays correct even if the product changes later)
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
                VALUES (:oid, :pid, :pname, :qty, :price)
            ");
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $item['id'],
                    ':pname' => $item['name'],
                    ':qty'   => $item['qty'],
                    ':price' => $item['price'],
                ]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            header("Location: /order-success.php?order_id={$orderId}");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('Checkout DB error: ' . $e->getMessage());
            $error = 'Sorry, we could not place your order right now. Please try again in a moment.';
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout | Artisan & Co.';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <h2>Checkout</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error my-16"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form-card checkout-card mt-20">
            <?= csrfField() ?>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="customer_name" value="<?= e($customerName) ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="customer_email" value="<?= e($customerEmail) ?>" required>
            </div>
            <div class="form-group">
                <label>Shipping Address</label>
                <textarea name="shipping_address" rows="3" required><?= e($shippingAddress) ?></textarea>
            </div>
            <div class="form-group">
                <label>Promo Code (Optional — try <?= e(COUPON_CODE) ?>)</label>
                <div class="flex gap-8">
                    <input type="text" name="promo_code" value="<?= e($promoCode) ?>" placeholder="<?= e(COUPON_CODE) ?>">
                    <button type="submit" name="apply_coupon" value="1" class="btn btn-outline" formnovalidate>Apply</button>
                </div>
            </div>

            <div class="totals-box">
                <p>Subtotal: <strong><?= formatPrice($subtotal) ?></strong></p>
                <?php if ($discount > 0): ?>
                    <p class="text-success">Promo Discount (<?= COUPON_PERCENT ?>%): <strong>-<?= formatPrice($discount) ?></strong></p>
                <?php endif; ?>
                <p class="text-lg mt-6">Total Payable: <strong><?= formatPrice($total) ?></strong></p>
            </div>

            <button type="submit" name="place_order" value="1" class="btn btn-primary w-full">Place Order</button>
        </form>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
