<?php
/** Rules that need no database: pricing and the cart. Run: php tests/unit.php */
require __DIR__ . '/lib.php';

/** Stand-in for the products table. */
class FakeProductRepo extends ProductRepo {
    public function __construct(public array $rows) {}
    public function find(int $id): ?array { return $this->rows[$id] ?? null; }
    public function findMany(array $ids): array {
        return array_intersect_key($this->rows, array_flip(array_map('intval', $ids)));
    }
}

function fakeProducts(): FakeProductRepo {
    return new FakeProductRepo([
        1 => ['id' => 1, 'name' => 'Lamp', 'price' => '1299.00', 'stock' => 13],
        2 => ['id' => 2, 'name' => 'Mug', 'price' => '499.00', 'stock' => 3],
        6 => ['id' => 6, 'name' => 'Pendant', 'price' => '449.00', 'stock' => 0],
    ]);
}

echo "Pricing\n";
test('valid code gives the set percentage off', function () {
    assertSame([round(998 * COUPON_PERCENT / 100, 2), COUPON_CODE], Pricing::couponDiscount(998, COUPON_CODE));
});
test('code is not case or space sensitive', function () {
    assertSame(COUPON_CODE, Pricing::couponDiscount(100, '  ' . strtolower(COUPON_CODE) . ' ')[1]);
});
test('wrong or empty code gives nothing', function () {
    assertSame([0.0, null], Pricing::couponDiscount(998, 'NOPE'));
    assertSame([0.0, null], Pricing::couponDiscount(998, null));
});
test('totals add up', function () {
    $t = Pricing::totals(998, COUPON_CODE);
    assertSame(998.0, (float)$t['subtotal']);
    assertSame(round(998 - 998 * COUPON_PERCENT / 100, 2), round($t['total'], 2));
});
test('new order records the coupon percentage', function () {
    assertSame((float)COUPON_PERCENT, Pricing::totals(500, COUPON_CODE)['percent']);
    assertSame(null, Pricing::totals(500, '')['percent']);
});
test('existing order is priced at its own percentage', function () {
    $t = Pricing::totalsAtPercent(500, 15.0);
    assertSame(75.0, $t['discount']);
    assertSame(425.0, (float)$t['total']);
    assertSame(0.0, Pricing::totalsAtPercent(500, null)['discount']);
});
test('older orders: percentage recovered from saved amounts', function () {
    assertSame(10.0, Pricing::impliedPercent(99.80, 998));
    assertSame(10.0, Pricing::impliedPercent(119.80, 1198));
    assertSame(15.0, Pricing::impliedPercent(49.95, 333));   // 15% of 333 = 49.95
    assertSame(12.5, Pricing::impliedPercent(56.13, 449));   // 12.5% of 449 = 56.125 -> 56.13
    assertSame(null, Pricing::impliedPercent(0, 998));
    assertSame(null, Pricing::impliedPercent(10, 0));
});
test('total is never negative', function () {
    assertSame(0, Pricing::totals(0, COUPON_CODE)['total'] <=> 0);
});

echo "Cart\n";
test('add puts units in the cart', function () {
    $items = [];
    $cart = new Cart($items, fakeProducts());
    assertSame(null, $cart->add(2, 2));
    assertSame([2 => 2], $items, 'session array');
    assertSame(2, $cart->count());
});
test('add above stock is capped with a warning', function () {
    $items = [2 => 2];
    $cart = new Cart($items, fakeProducts());
    $warning = $cart->add(2, 5);
    assertSame(3, $items[2]);
    assertTrue(str_contains($warning, 'Only 3 unit(s) of Mug'), 'warning text');
});
test('add of an out-of-stock or unknown product is refused', function () {
    $items = [];
    $cart = new Cart($items, fakeProducts());
    assertThrows('out of stock', fn() => $cart->add(6));
    assertThrows('out of stock', fn() => $cart->add(999));
    assertSame([], $items);
});
test('add of zero or negative counts as one', function () {
    $items = [];
    (new Cart($items, fakeProducts()))->add(1, -4);
    assertSame([1 => 1], $items);
});
test('update sets, caps and removes', function () {
    $items = [1 => 1, 2 => 1];
    $cart = new Cart($items, fakeProducts());
    assertSame(null, $cart->update(1, 4));
    assertSame(4, $items[1]);
    assertTrue(str_contains($cart->update(2, 9), 'maximum available stock (3)'), 'cap warning');
    assertSame(3, $items[2]);
    $cart->update(1, 0);
    assertTrue(!isset($items[1]), 'removed at 0');
});
test('lines drop gone/out-of-stock products and cap quantities', function () {
    $items = [1 => 2, 2 => 7, 6 => 1, 999 => 1];
    $cart = new Cart($items, fakeProducts());
    $r = $cart->lines();
    assertSame([1, 2], array_column($r['lines'], 'id'), 'kept lines');
    assertSame(3, $r['lines'][1]['qty'], 'mug capped to stock');
    assertSame(2 * 1299 + 3 * 499, (int)$r['subtotal']);
    assertSame(['Pendant', 'An item'], $r['removed']);
    assertSame([1 => 2, 2 => 3], $items, 'session cleaned');
});
test('clear empties the cart', function () {
    $items = [1 => 1];
    $cart = new Cart($items, fakeProducts());
    $cart->clear();
    assertSame([], $items);
    assertTrue($cart->isEmpty(), 'isEmpty');
});

echo "Checkout form\n";
test('missing or bad fields are reported', function () {
    assertTrue(str_contains(OrderService::validateCustomer('', 'a@b.co', 'x'), 'required'), 'empty name');
    assertTrue(str_contains(OrderService::validateCustomer('A', 'not-an-email', 'x'), 'valid email'), 'bad email');
    assertSame(null, OrderService::validateCustomer('A', 'a@b.co', '1 Lane'));
});

finish();
