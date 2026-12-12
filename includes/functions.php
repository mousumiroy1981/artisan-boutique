<?php
/**
 * Shared functions. Sections: output, sign-in, form protection, messages,
 * pricing, orders, cart and wishlist.
 */

/* ---------- Output ---------- */

/** Safely escape text for HTML output (prevents XSS). */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Format an amount in Indian Rupees, e.g. ₹1,299. */
function formatPrice(float $amount): string {
    return '₹' . number_format($amount, 0, '.', ',');
}

/** Turn a title into a URL-friendly slug, e.g. "Wall Art" -> "wall-art". */
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item';
}

/** Print a reusable piece of HTML from includes/partials/<name>.php. */
function partial(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/partials/' . basename($name) . '.php';
}

/**
 * Go back to the page the visitor came from, but only within this site;
 * otherwise go to $fallback. Ends the request.
 */
function redirectBack(string $fallback = '/index.php'): never {
    $parts = parse_url($_SERVER['HTTP_REFERER'] ?? '') ?: [];
    $host = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $target = ($host !== '' && $host === ($_SERVER['HTTP_HOST'] ?? ''))
        ? ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '')
        : $fallback;
    header('Location: ' . $target);
    exit;
}

/* ---------- Sign-in ---------- */

/** The signed-in user's ID, or null. */
function currentUserId(): ?int {
    $id = $_SESSION['user_id'] ?? null;
    return $id ? (int)$id : null;
}

function isLoggedIn(): bool {
    return currentUserId() !== null;
}

/** Sign a user in. A new session ID stops session-fixation attacks. */
function loginUser(array $user): void {
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
}

/** Sign out completely: clear the session and its cookie. */
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Send visitors who are not signed in to the login page. */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Whether the signed-in user is an admin. The role is read from the database
 * (once per page), so removing admin rights takes effect immediately.
 */
function isAdmin(): bool {
    global $pdo;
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

/** Send non-admins away from admin pages. */
function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: /login.php');
        exit;
    }
}

/* ---------- Form protection (CSRF) ---------- */
// Every POST form prints csrfField(); includes/bootstrap.php rejects POSTs
// without the right token, so no page can forget the check.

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

/* ---------- One-time messages ---------- */

/** Store a message to show once, at the top of the next page. */
function setFlash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Print (and clear) the stored message, if any. Called by the header. */
function renderFlash(): void {
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    partial('flash', $flash);
}

/* ---------- Pricing ---------- */

/**
 * Discount for a promo code on a subtotal.
 * Returns [discount amount, the code if it is valid, else null].
 */
function couponDiscount(float $subtotal, ?string $code): array {
    if (strtoupper(trim((string)$code)) !== COUPON_CODE) {
        return [0.0, null];
    }
    return [round($subtotal * COUPON_PERCENT / 100, 2), COUPON_CODE];
}

/* ---------- Orders ---------- */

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

    [$discount] = couponDiscount($subtotal, $couponCode);
    $total = max(0, $subtotal - $discount);

    $sql = "UPDATE orders SET discount_amount = :disc, total_amount = :total"
         . ($subtotal <= 0 ? ", status = 'Cancelled'" : '')
         . " WHERE id = :id";
    $pdo->prepare($sql)->execute([':disc' => $discount, ':total' => $total, ':id' => $orderId]);
}

/** Items of the given orders, grouped by order id. */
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

/* ---------- Cart and wishlist ---------- */

/** Total quantity of items in the session cart. */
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

/** Number of saved wishlist items for the signed-in user. */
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
