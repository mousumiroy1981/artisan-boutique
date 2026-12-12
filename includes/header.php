<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? SHOP_NAME . ' | Create • Decorate • Inspire';
$currentPage = basename($_SERVER['PHP_SELF']);
$wishlistCount = getWishlistCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Dancing+Script:wght@600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<!-- Tier 1: Top Forest-Green Promo Bar -->
<div class="top-promo-bar">
    <div class="container promo-inner">
        <div>🎁 Free Shipping on orders above <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?> &nbsp;|&nbsp; Use code: <strong><?= e(COUPON_CODE) ?></strong> for <?= COUPON_PERCENT ?>% OFF</div>
        <div class="promo-links">
            <a href="/account.php">Track Order</a>
            <span>|</span>
            <a href="/contact.php">Help</a>
            <span>|</span>
            <a href="/contact.php">Contact</a>
        </div>
    </div>
</div>

<!-- Tier 2: Main Brand, Search Pill & Action Icons -->
<header class="main-header">
    <div class="container header-main-inner">
        <a href="/index.php" class="brand-lockup">
            <span class="brand-palette">🎨</span>
            <div>
                <div class="brand-name">Artisan <span>&amp;</span> Co.</div>
                <div class="brand-tagline">Create • Decorate • Inspire</div>
            </div>
        </a>

        <form action="/shop.php" method="GET" class="search-pill">
            <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search for handmade products...">
            <button type="submit" aria-label="Search">🔍</button>
        </form>

        <div class="header-user-actions">
            <a href="/wishlist.php" class="icon-badge" title="Wishlist">
                ♡ <span class="count-dot"><?= $wishlistCount ?></span>
            </a>
            <a href="/cart.php" class="icon-badge" title="Shopping Cart">
                🛒 <span class="count-dot"><?= cart()->count() ?></span>
            </a>
            <?php if (isLoggedIn()): ?>
                <a href="/account.php" class="btn-pill-green">My Account</a>
                <?php if (isAdmin()): ?>
                    <a href="/admin/index.php" class="btn-pill-gold">Admin</a>
                <?php endif; ?>
                <a href="/logout.php" class="btn-pill-outline">Logout</a>
            <?php else: ?>
                <a href="/login.php" class="btn-pill-green">Login / Register</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tier 3: Category & Navigation Bar -->
    <nav class="sub-nav">
        <div class="container sub-nav-inner">
            <a href="/index.php" class="<?= $currentPage === 'index.php' ? 'nav-pill-active' : '' ?>">🏠 Home</a>
            <a href="/shop.php" class="<?= $currentPage === 'shop.php' ? 'nav-pill-active' : '' ?>">Shop All</a>
            <a href="/shop.php?category=handmade-decor">Handmade Décor</a>
            <a href="/shop.php?category=diy-kits">DIY Kits</a>
            <a href="/shop.php?category=handmade-gifts">Handmade Gifts</a>
            <a href="/about.php" class="<?= $currentPage === 'about.php' ? 'nav-pill-active' : '' ?>">About Us</a>
            <a href="/contact.php" class="<?= $currentPage === 'contact.php' ? 'nav-pill-active' : '' ?>">Contact</a>
        </div>
    </nav>
</header>
<main>
<?php renderFlash(); ?>
