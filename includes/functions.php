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
    $sessionRole = $_SESSION['user']['role']
        ?? $_SESSION['role']
        ?? $_SESSION['user_role']
        ?? '';
    if ($sessionRole === 'admin') {
        return true;
    }
    $userId = currentUserId();
    if ($userId && isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT role FROM profiles WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $userId]);
            $dbRole = (string)$stmt->fetchColumn();
            if ($dbRole === 'admin') {
                $_SESSION['role'] = 'admin';
                return true;
            }
        } catch (Exception $e) {
            return false;
        }
    }
    return false;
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
