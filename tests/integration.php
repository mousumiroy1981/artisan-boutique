<?php
/**
 * Order rules against a real database: placing, cancelling, restocking,
 * status changes. Uses the TEST database (DEV_DB_NAME in .env) and removes
 * everything it creates. Refuses to run against the live database.
 * Run: php tests/integration.php
 */
require __DIR__ . '/lib.php';

// Settings from the environment, else from .env
$env = [];
foreach (@file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*)$/', $line, $m)) {
        $env[$m[1]] = trim($m[2], " \"'");
    }
}
$cfg = fn(string $k, string $default = '') => getenv($k) ?: ($env[$k] ?? $default);
$testDb = $cfg('DEV_DB_NAME');
if ($testDb === '' || $testDb === $cfg('DB_NAME')) {
    fwrite(STDERR, "Refusing to run: DEV_DB_NAME must name a test database different from DB_NAME (live).\n");
    exit(2);
}
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
$ca = $cfg('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
if (file_exists($ca)) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
}
$pdo = new PDO("mysql:host={$cfg('DB_HOST')};port={$cfg('DB_PORT', '4000')};dbname={$testDb};charset=utf8mb4",
    $cfg('DB_USER'), $cfg('DB_PASS'), $options);
echo "Test database: {$testDb}\n";

$orders = new OrderRepo($pdo);
$products = new ProductRepo($pdo);
$service = new OrderService($pdo, $orders, $products);

// ---- Test data, removed at the end ----
$tag = 'zz-test-' . bin2hex(random_bytes(4));
$made = ['products' => [], 'profiles' => [], 'orders' => []];
function makeProduct(PDO $pdo, string $tag, string $name, float $price, int $stock, array &$made): int {
    $pdo->prepare("INSERT INTO products (name, slug, price, stock) VALUES (:n, :s, :p, :st)")
        ->execute([':n' => "$name ($tag)", ':s' => "$tag-" . slugify($name), ':p' => $price, ':st' => $stock]);
    return $made['products'][] = (int)$pdo->lastInsertId();
}
function makeProfile(PDO $pdo, string $tag, string $who, array &$made): int {
    $pdo->prepare("INSERT INTO profiles (full_name, email, password_hash) VALUES (:n, :e, 'x')")
        ->execute([':n' => "Test $who", ':e' => "$tag-$who@example.test"]);
    return $made['profiles'][] = (int)$pdo->lastInsertId();
}
function slugify(string $t): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-'); }
function stockOf(PDO $pdo, int $id): int {
    $s = $pdo->prepare("SELECT stock FROM products WHERE id = ?"); $s->execute([$id]); return (int)$s->fetchColumn();
}
function line(ProductRepo $products, int $id, int $qty): array {
    $p = $products->find($id);
    return ['id' => $id, 'name' => $p['name'], 'price' => (float)$p['price'], 'qty' => $qty, 'line_total' => (float)$p['price'] * $qty];
}
$customer = ['name' => 'Test Buyer', 'email' => 'buyer@example.test', 'address' => '1 Test Lane'];

try {
    $a = makeProduct($pdo, $tag, 'Product A', 100, 5, $made);
    $b = makeProduct($pdo, $tag, 'Product B', 250, 4, $made);
    $alice = makeProfile($pdo, $tag, 'alice', $made);
    $bob = makeProfile($pdo, $tag, 'bob', $made);

    echo "Placing orders\n";
    $o1 = null;
    test('order takes stock and saves totals with the promo code', function () use ($service, $products, $orders, $pdo, $a, $customer, &$o1, &$made) {
        $o1 = $made['orders'][] = $service->place([line($products, $a, 2)], $customer, strtolower(COUPON_CODE), null);
        assertSame(3, stockOf($pdo, $a), 'stock after order');
        $o = $orders->find($o1);
        assertSame(COUPON_CODE, $o['coupon_code']);
        assertSame((float)COUPON_PERCENT, (float)$o['coupon_percent'], 'percentage stored');
        assertSame(round(200 * COUPON_PERCENT / 100, 2), (float)$o['discount_amount']);
        assertSame(200 - round(200 * COUPON_PERCENT / 100, 2), (float)$o['total_amount']);
        assertSame('Confirmed', $o['status']);
        $items = $orders->itemsByOrder([$o1])[$o1];
        assertSame(1, count($items));
        assertSame(2, (int)$items[0]['quantity']);
        assertSame(100.0, (float)$items[0]['unit_price']);
    });
    test('order without a code has no discount', function () use ($service, $products, $orders, $pdo, $b, $customer, &$made) {
        $id = $made['orders'][] = $service->place([line($products, $b, 1)], $customer, '', null);
        $o = $orders->find($id);
        assertSame(null, $o['coupon_code']);
        assertSame(null, $o['coupon_percent']);
        assertSame(250.0, (float)$o['total_amount']);
        assertSame(3, stockOf($pdo, $b), 'stock B');
        $service->cancel($id); // put it back
        assertSame(4, stockOf($pdo, $b), 'stock B restored');
    });
    test('not enough stock: nothing is taken, no order is saved', function () use ($service, $products, $pdo, $a, $b, $customer) {
        $before = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        assertThrows('does not have enough stock', fn() =>
            $service->place([line($products, $b, 1), line($products, $a, 50)], $customer, null, null));
        assertSame(4, stockOf($pdo, $b), 'stock B unchanged (rolled back)');
        assertSame(3, stockOf($pdo, $a), 'stock A unchanged');
        assertSame($before, (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(), 'order count');
    });
    test('empty cart cannot be ordered', function () use ($service, $customer) {
        assertThrows('empty', fn() => $service->place([], $customer, null, null));
    });

    echo "Customer cancelling\n";
    $o2 = $made['orders'][] = $service->place([line($products, $a, 1), line($products, $b, 2)], $customer, COUPON_CODE, $alice);
    $items = $orders->itemsByOrder([$o2])[$o2];
    $itemA = (int)$items[0]['id'];
    test("someone else's order is not found", function () use ($service, $o2, $bob) {
        assertThrows('Order not found', fn() => $service->cancel($o2, null, $bob));
    });
    test('cancelling one item restocks it and recalculates the total', function () use ($service, $orders, $pdo, $o2, $itemA, $alice, $a) {
        assertSame(2, stockOf($pdo, $a), 'stock A before');
        assertSame(1, $service->cancel($o2, [$itemA], $alice));
        assertSame(3, stockOf($pdo, $a), 'stock A after');
        $o = $orders->find($o2);
        $expectDiscount = round(500 * COUPON_PERCENT / 100, 2);
        assertSame($expectDiscount, (float)$o['discount_amount']);
        assertSame(500 - $expectDiscount, (float)$o['total_amount']);
        assertSame('Confirmed', $o['status'], 'order still open');
    });
    test('the same item cannot be cancelled twice', function () use ($service, $o2, $itemA, $alice) {
        assertThrows('already cancelled', fn() => $service->cancel($o2, [$itemA], $alice));
    });

    echo "Admin status changes\n";
    test('status can move forward', function () use ($service, $orders, $o2) {
        assertSame("Order #{$o2} marked Shipped.", $service->changeStatus($o2, 'Shipped'));
        assertSame('Shipped', $orders->find($o2)['status']);
        assertSame("Order #{$o2} is already Shipped.", $service->changeStatus($o2, 'Shipped'));
    });
    test('customer cannot cancel once shipped', function () use ($service, $o2, $alice) {
        assertThrows('can no longer be cancelled', fn() => $service->cancel($o2, null, $alice));
    });
    test('unknown status or order is refused', function () use ($service, $o2) {
        assertThrows('Unknown order or status', fn() => $service->changeStatus($o2, 'Bogus'));
        assertThrows('Unknown order or status', fn() => $service->changeStatus(-1, 'Packed'));
    });
    test('admin cancel returns all remaining stock and zeroes the order', function () use ($service, $orders, $pdo, $o2, $b) {
        assertSame(2, stockOf($pdo, $b), 'stock B before');
        $service->changeStatus($o2, 'Cancelled');
        assertSame(4, stockOf($pdo, $b), 'stock B after');
        $o = $orders->find($o2);
        assertSame('Cancelled', $o['status']);
        assertSame(0.0, (float)$o['total_amount']);
    });
    test('a cancelled order cannot be re-opened', function () use ($service, $o2) {
        assertThrows('cannot be re-opened', fn() => $service->changeStatus($o2, 'Packed'));
        assertThrows('already cancelled', fn() => $service->cancel($o2));
    });

    echo "Coupon settings changed after ordering\n";
    // Orders saved directly, as if placed with an older 15% code "OLD15"
    $oldOrder = function (?float $storedPercent, float $discount) use ($orders, $products, $a, $b, &$made): array {
        $id = $made['orders'][] = $orders->create([
            'user_id' => null, 'customer_name' => 'Old', 'customer_email' => 'old@example.test',
            'shipping_address' => 'x', 'coupon_code' => $discount > 0 ? 'OLD15' : null,
            'coupon_percent' => $storedPercent, 'discount_amount' => $discount,
            'total_amount' => 600 - $discount, 'status' => 'Confirmed',
        ]);
        $orders->addItem($id, $a, 'A', 1, 100);   // 100
        $orders->addItem($id, $b, 'B', 2, 250);   // 500
        $products->changeStock($a, -1);           // as a real order would
        $products->changeStock($b, -2);
        $items = $orders->itemsByOrder([$id])[$id];
        return [$id, (int)$items[0]['id']];
    };
    test('order keeps its stored 15% after an item is cancelled', function () use ($service, $orders, $oldOrder) {
        [$id, $itemA] = $oldOrder(15.0, 90.0);
        $service->cancel($id, [$itemA]);
        $o = $orders->find($id);
        assertSame(75.0, (float)$o['discount_amount'], '15% of 500');
        assertSame(425.0, (float)$o['total_amount']);
    });
    test('older order without a stored percentage keeps its 15% too', function () use ($service, $orders, $oldOrder) {
        [$id, $itemA] = $oldOrder(null, 90.0);
        $service->cancel($id, [$itemA]);
        $o = $orders->find($id);
        assertSame(75.0, (float)$o['discount_amount'], '15% of 500');
        assertSame(425.0, (float)$o['total_amount']);
    });
    test('order that had no discount gets none after a cancel', function () use ($service, $orders, $oldOrder) {
        [$id, $itemA] = $oldOrder(null, 0.0);
        $service->cancel($id, [$itemA]);
        $o = $orders->find($id);
        assertSame(0.0, (float)$o['discount_amount']);
        assertSame(500.0, (float)$o['total_amount']);
    });

    test('cancelling every item one by one cancels the order', function () use ($service, $orders, $pdo, $o1, $a) {
        $items = $orders->itemsByOrder([$o1])[$o1];
        $service->cancel($o1, [(int)$items[0]['id']]);
        assertSame('Cancelled', $orders->find($o1)['status']);
        assertSame(5, stockOf($pdo, $a), 'all of A back');
    });
} finally {
    // Remove everything this run created
    if ($made['orders']) {
        $in = implode(',', array_map('intval', $made['orders']));
        $pdo->exec("DELETE FROM order_items WHERE order_id IN ($in)");
        $pdo->exec("DELETE FROM orders WHERE id IN ($in)");
    }
    foreach ($made['products'] as $id) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    }
    foreach ($made['profiles'] as $id) {
        $pdo->prepare("DELETE FROM profiles WHERE id = ?")->execute([$id]);
    }
    $left = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE slug LIKE '$tag%'")->fetchColumn();
    echo "Cleanup: " . ($left === 0 ? 'test rows removed' : "$left test products left!") . "\n";
}
finish();
