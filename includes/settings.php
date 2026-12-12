<?php
/**
 * Shop settings and business rules: change them here, in one place.
 */

const SHOP_NAME = 'Artisan & Co.';

// Promo code: one code, a percentage off the order subtotal
const COUPON_CODE = 'ART10';
const COUPON_PERCENT = 10;

// Shown to customers ("Free Shipping on orders above ₹999").
// Note: no shipping charge is calculated at checkout yet.
const FREE_SHIPPING_THRESHOLD = 999;

// Order statuses, in the order an order moves through them
const ORDER_STATUSES = ['Confirmed', 'Packed', 'Shipped', 'Delivered', 'Cancelled'];

// Customers may cancel only before the parcel is shipped
const CUSTOMER_CANCELLABLE_STATUSES = ['Confirmed', 'Packed'];

// Product page: show "Low Stock — Only N left" at or below this number
const LOW_STOCK_LEVEL = 5;

// Google Gemini model used by the chat assistant (needs GEMINI_API_KEY)
const GEMINI_MODEL = 'gemini-3.8-flash';
