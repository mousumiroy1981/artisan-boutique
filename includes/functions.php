<?php
// Add or update this helper inside includes/functions.php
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
