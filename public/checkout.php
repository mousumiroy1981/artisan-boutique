<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$cart = cart();
$result = $cart->lines();
if ($result['removed']) {
    setFlash("{$result['removed'][0]} is out of stock and was removed from your cart.", 'error');
    header('Location: /cart.php');
    exit;
}
if (!$result['lines']) {
    header('Location: /cart.php');
    exit;
}
$cartItems = $result['lines'];
$subtotal = $result['subtotal'];

$error = '';
$promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));
$totals = Pricing::totals($subtotal, $promoCode);
$discount = $totals['discount'];
$total = $totals['total'];
if ($promoCode !== '' && $totals['coupon'] === null && isset($_POST['apply_coupon'])) {
    $error = 'Sorry, that promo code is not valid.';
}

// Keep what the customer typed when the page reloads (e.g. after Apply);
// otherwise pre-fill from the signed-in account.
$customerName = trim($_POST['customer_name'] ?? ($_SESSION['user_name'] ?? ''));
$customerEmail = trim($_POST['customer_email'] ?? ($_SESSION['user_email'] ?? ''));
$shippingAddress = trim($_POST['shipping_address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $error = OrderService::validateCustomer($customerName, $customerEmail, $shippingAddress) ?? '';
    if ($error === '') {
        try {
            $orderId = orderService()->place(
                $cartItems,
                ['name' => $customerName, 'email' => $customerEmail, 'address' => $shippingAddress],
                $promoCode,
                currentUserId()
            );
            $cart->clear();
            header("Location: /order-success.php?order_id={$orderId}");
            exit;
        } catch (PDOException $e) {
            error_log('Checkout DB error: ' . $e->getMessage());
            $error = 'Sorry, we could not place your order right now. Please try again in a moment.';
        } catch (RuntimeException $e) {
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
