-- Each order keeps the discount percentage it was placed with, so changing
-- the coupon in includes/settings.php never changes older orders.
ALTER TABLE orders ADD COLUMN coupon_percent DECIMAL(5,2) NULL AFTER coupon_code;
-- Orders placed so far used ART10 at 10%
UPDATE orders SET coupon_percent = 10 WHERE coupon_code = 'ART10' AND coupon_percent IS NULL;
