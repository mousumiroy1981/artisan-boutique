<?php
/**
 * Product card used on the home, shop and wishlist pages.
 * Vars: $item (product row), $mode: 'shop' (default) or 'wishlist'.
 */
$mode = $mode ?? 'shop';
$inStock = (int)$item['stock'] > 0;
$url = '/product.php?slug=' . e($item['slug']);
?>
<article class="product-card">
    <div class="product-thumb-wrap">
        <?php if ($mode === 'wishlist'): ?>
            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
        <?php else: ?>
            <a href="<?= $url ?>">
                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>">
            </a>
        <?php endif; ?>
        <?php if (!$inStock): ?>
            <span class="stock-badge">Out of Stock</span>
        <?php endif; ?>
        <?php if ($mode !== 'wishlist'): ?>
            <form method="POST" action="/wishlist.php">
                <?= csrfField() ?>
                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="wishlist-float-btn" title="Save to Wishlist">&hearts;</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="product-info">
        <a href="<?= $url ?>" class="product-name"><?= e($item['name']) ?></a>
        <?php if ($mode === 'wishlist'): ?>
            <div class="product-bottom-row mt-14">
                <span class="price-sale"><?= formatPrice((float)$item['price']) ?></span>
                <div class="flex gap-6">
                    <?php if ($inStock): ?>
                        <form method="POST" action="/cart.php">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn-cart-sm">Add</button>
                        </form>
                    <?php else: ?>
                        <button type="button" class="btn-cart-sm" disabled>Out of Stock</button>
                    <?php endif; ?>
                    <form method="POST" action="/wishlist.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="remove" value="1">
                        <button type="submit" class="btn btn-outline btn-xs">&times;</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="product-rating">
                <span>★ <?= number_format((float)$item['rating'], 1) ?></span> (<?= (int)$item['reviews_count'] ?> reviews)
            </div>
            <div class="product-bottom-row">
                <div>
                    <span class="price-sale"><?= formatPrice((float)$item['price']) ?></span>
                    <?php if (!empty($item['original_price'])): ?>
                        <span class="price-mrp"><?= formatPrice((float)$item['original_price']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($inStock): ?>
                    <form method="POST" action="/cart.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn-cart-sm">🛒 Add to Cart</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn-cart-sm" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>
