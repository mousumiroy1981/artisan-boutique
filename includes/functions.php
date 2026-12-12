<?php
/**
 * Shared functions. Sections: output, sign-in, form protection, messages,
 * cart and orders (thin helpers over includes/Service), wishlist.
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

/* ---------- Cart and orders (code in includes/Service and includes/Repo) ---------- */

/** The visitor's cart (kept in the session). */
function cart(): Cart {
    global $pdo;
    static $cart = null;
    if ($cart === null) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $cart = new Cart($_SESSION['cart'], new ProductRepo($pdo));
    }
    return $cart;
}

function orderRepo(): OrderRepo {
    global $pdo;
    return new OrderRepo($pdo);
}

function orderService(): OrderService {
    global $pdo;
    return new OrderService($pdo, new OrderRepo($pdo), new ProductRepo($pdo));
}

/* ---------- Wishlist ---------- */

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
