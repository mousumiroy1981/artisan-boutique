<?php

/**
 * Safely escape HTML output to prevent XSS.
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format numeric amounts in Indian Rupees (₹).
 */
function formatPrice(float $amount): string {
    return '₹' . number_format($amount, 0, '.', ',');
}

/**
 * Convert a product or category title into a URL-friendly slug.
 */
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item';
}

/**
 * Return the signed-in user's ID or null.
 */
function currentUserId(): ?int {
    $id = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? null);
    return $id ? (int)$id : null;
}

/**
 * Check whether any user is currently signed in.
 */
function isLoggedIn(): bool {
    return currentUserId() !== null;
}

/**
 * Redirect unauthenticated visitors to the login page.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Check whether the signed-in user has the 'admin' role.
 */
function isAdmin(): bool {
    global $pdo;
    // Always read the role from the database (once per page), so removing
    // someone's admin rights takes effect immediately, not at their next login.
    static $cache = [];
    $userId = currentUserId();
    if (!$userId || !isset($pdo)) {
        return false;
    }
    if (!array_key_exists($userId, $cache)) {
        try {
            $stmt = $pdo->prepare("SELECT role FROM profiles WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $userId]);
            $cache[$userId] = ((string)$stmt->fetchColumn() === 'admin');
        } catch (Exception $e) {
            $cache[$userId] = false;
        }
    }
    return $cache[$userId];
}

/**
 * Protection against forged form submissions (CSRF): every form that changes
 * something includes csrfField(), and its handler calls verifyCsrf().
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool {
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrfToken(), $sent);
}

/**
 * Protect admin routes by redirecting non-admin visitors.
 */
function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: /login.php');
        exit;
    }
}

/** Order statuses, in the order an order moves through them. */
const ORDER_STATUSES = ['Confirmed', 'Packed', 'Shipped', 'Delivered', 'Cancelled'];

/** Customers may cancel only before the parcel is shipped. */
const CUSTOMER_CANCELLABLE_STATUSES = ['Confirmed', 'Packed'];

/**
 * Store a one-time message to show on the next page.
 */
function setFlash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/**
 * Print (and clear) the one-time message, if any.
 */
function renderFlash(): void {
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $class = $flash['type'] === 'error' ? 'alert alert-error' : 'alert';
    echo '<div class="' . $class . '">' . e($flash['message']) . '</div>';
}

/**
 * Cancel items of an order and put their quantity back into stock.
 *
 * $itemIds = null cancels every item still active (the whole order).
 * $customerId set: the order must belong to that customer and must not be
 * shipped yet. Admin calls pass null and may cancel at any stage.
 * Returns how many items were cancelled. Throws RuntimeException with a
 * message that is safe to show to the user.
 */
function cancelOrderItems(PDO $pdo, int $orderId, ?array $itemIds = null, ?int $customerId = null): int {
    $pdo->beginTransaction();
    try {
        $orderStmt = $pdo->prepare("SELECT id, user_id, status, coupon_code FROM orders WHERE id = :id FOR UPDATE");
        $orderStmt->execute([':id' => $orderId]);
        $order = $orderStmt->fetch();

        if (!$order || ($customerId !== null && (int)$order['user_id'] !== $customerId)) {
            throw new RuntimeException('Order not found.');
        }
        if ($order['status'] === 'Cancelled') {
            throw new RuntimeException("Order #{$orderId} is already cancelled.");
        }
        if ($customerId !== null && !in_array($order['status'], CUSTOMER_CANCELLABLE_STATUSES, true)) {
            throw new RuntimeException("Order #{$orderId} is already {$order['status']} and can no longer be cancelled. Please contact us for help.");
        }

        $itemStmt = $pdo->prepare("SELECT id, product_id, quantity FROM order_items WHERE order_id = :oid AND status = 'Active' FOR UPDATE");
        $itemStmt->execute([':oid' => $orderId]);
        $toCancel = [];
        foreach ($itemStmt->fetchAll() as $item) {
            if ($itemIds === null || in_array((int)$item['id'], $itemIds, true)) {
                $toCancel[] = $item;
            }
        }
        if (!$toCancel) {
            throw new RuntimeException('That item is already cancelled.');
        }

        $markStmt = $pdo->prepare("UPDATE order_items SET status = 'Cancelled' WHERE id = :id");
        $restockStmt = $pdo->prepare("UPDATE products SET stock = stock + :qty WHERE id = :pid");
        foreach ($toCancel as $item) {
            $markStmt->execute([':id' => $item['id']]);
            // product_id is NULL if the product was deleted; nothing to restock then
            if ($item['product_id'] !== null) {
                $restockStmt->execute([':qty' => (int)$item['quantity'], ':pid' => (int)$item['product_id']]);
            }
        }

        recalculateOrderTotal($pdo, $orderId, $order['coupon_code']);
        $pdo->commit();
        return count($toCancel);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Recompute an order's discount and total from its active items.
 * When no active items remain, the order becomes Cancelled.
 */
function recalculateOrderTotal(PDO $pdo, int $orderId, ?string $couponCode): void {
    $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(quantity * unit_price), 0) FROM order_items WHERE order_id = :oid AND status = 'Active'");
    $sumStmt->execute([':oid' => $orderId]);
    $subtotal = (float)$sumStmt->fetchColumn();

    $discount = (strtoupper((string)$couponCode) === 'ART10') ? round($subtotal * 0.10, 2) : 0.0;
    $total = max(0, $subtotal - $discount);

    $sql = "UPDATE orders SET discount_amount = :disc, total_amount = :total"
         . ($subtotal <= 0 ? ", status = 'Cancelled'" : '')
         . " WHERE id = :id";
    $pdo->prepare($sql)->execute([':disc' => $discount, ':total' => $total, ':id' => $orderId]);
}

/**
 * Fetch the items of the given orders, grouped by order id.
 */
function getOrderItems(PDO $pdo, array $orderIds): array {
    if (!$orderIds) {
        return [];
    }
    $orderIds = array_map('intval', $orderIds);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id");
    $stmt->execute($orderIds);
    $grouped = [];
    foreach ($stmt->fetchAll() as $item) {
        $grouped[(int)$item['order_id']][] = $item;
    }
    return $grouped;
}

/**
 * Return total quantity of items currently in the session cart.
 */
function getCartCount(): int {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $total += max(0, (int)$qty);
    }
    return $total;
}

/**
 * Return total saved wishlist items for the signed-in user.
 */
function getWishlistCount(): int {
    global $pdo;
    $userId = currentUserId();
    if (!$userId || !isset($pdo)) {
        return 0;
    }
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlists WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Render a product card with automatic Out of Stock protection.
 */
function renderProductCard(array $p): void {
    $inStock = (int)($p['stock'] ?? 0) > 0;
    $img = !empty($p['image_url']) ? e($p['image_url']) : '/assets/images/placeholder.jpg';
    $discount = (!empty($p['original_price']) && $p['original_price'] > $p['price'])
        ? round((($p['original_price'] - $p['price']) / $p['original_price']) * 100)
        : 0;
    ?>
    <div class="product-card">
        <a href="/product.php?slug=<?= e($p['slug']) ?>" class="product-img-wrap">
            <img src="<?= $img ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <?php if (!$inStock): ?>
                <span class="badge badge-out" style="background:#8b2635; color:#fff;">Out of Stock</span>
            <?php elseif ($discount > 0): ?>
                <span class="badge"><?= $discount ?>% OFF</span>
            <?php endif; ?>
        </a>
        <div class="product-info">
            <?php if (!empty($p['category_name'])): ?>
                <span class="product-cat"><?= e($p['category_name']) ?></span>
            <?php endif; ?>
            <h3><a href="/product.php?slug=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3>
            <div class="price-row">
                <span class="price"><?= formatPrice((float)$p['price']) ?></span>
                <?php if (!empty($p['original_price']) && $p['original_price'] > $p['price']): ?>
                    <span class="orig-price"><?= formatPrice((float)$p['original_price']) ?></span>
                <?php endif; ?>
            </div>
            <div style="margin-top:12px;">
                <?php if ($inStock): ?>
                    <form method="POST" action="/cart.php">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-primary" style="width:100%;">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-outline" disabled style="width:100%; opacity:0.55; cursor:not-allowed;">
                        Out of Stock
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}
