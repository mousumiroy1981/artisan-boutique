<?php
/** Money rules: promo code discount and order totals. No database. */
class Pricing {
    /**
     * Discount for a promo code on a subtotal.
     * Returns [discount amount, the code if it is valid, else null].
     */
    public static function couponDiscount(float $subtotal, ?string $code): array {
        if (strtoupper(trim((string)$code)) !== COUPON_CODE) {
            return [0.0, null];
        }
        return [round($subtotal * COUPON_PERCENT / 100, 2), COUPON_CODE];
    }

    /**
     * Subtotal, discount, total, the accepted promo code (or null) and its
     * percentage (or null), for a new order.
     */
    public static function totals(float $subtotal, ?string $code): array {
        [$discount, $coupon] = self::couponDiscount($subtotal, $code);
        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total'    => max(0, $subtotal - $discount),
            'coupon'   => $coupon,
            'percent'  => $coupon !== null ? (float)COUPON_PERCENT : null,
        ];
    }

    /**
     * Totals for an existing order at the percentage it was placed with,
     * so later changes to the coupon settings never change old orders.
     */
    public static function totalsAtPercent(float $subtotal, ?float $percent): array {
        $discount = $percent ? round($subtotal * $percent / 100, 2) : 0.0;
        return ['subtotal' => $subtotal, 'discount' => $discount, 'total' => max(0, $subtotal - $discount)];
    }

    /**
     * The percentage an older order was given, worked out from its saved
     * amounts (orders from before coupon_percent was stored). Rounded to
     * 2 decimals, which recovers e.g. exactly 10 from 99.80 off 998.00.
     */
    public static function impliedPercent(float $discount, float $subtotal): ?float {
        if ($discount <= 0 || $subtotal <= 0) {
            return null;
        }
        return round($discount / $subtotal * 100, 2);
    }
}
