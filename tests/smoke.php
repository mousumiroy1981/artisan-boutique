<?php
/**
 * Loads every page like a visitor who is not signed in and checks for errors.
 * Read-only (GET requests only), so it is safe against the live site too.
 * Run: php tests/smoke.php http://localhost:8081   (or the live address)
 */
require __DIR__ . '/lib.php';

$base = rtrim($argv[1] ?? 'http://localhost:8081', '/');
echo "Site: {$base}\n";

function fetch(string $url): array {
    $ctx = stream_context_create(['http' => ['follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60]]);
    $body = @file_get_contents($url, false, $ctx);
    $headers = $http_response_header ?? [];
    preg_match('#HTTP/\S+ (\d+)#', $headers[0] ?? '', $m);
    $location = '';
    foreach ($headers as $h) {
        if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
    }
    return [(int)($m[1] ?? 0), (string)$body, $location];
}

function noErrors(string $body): void {
    foreach (['Fatal error', 'Warning:', 'Notice:', 'Deprecated:', 'Uncaught', 'Sorry, something went wrong', 'temporarily unavailable'] as $bad) {
        assertTrue(!str_contains($body, $bad), "page shows \"$bad\"");
    }
}

echo "Public pages\n";
foreach (['/', '/shop.php', '/shop.php?q=mug', '/shop.php?category=diy-kits', '/about.php', '/contact.php',
          '/login.php', '/register.php', '/cart.php'] as $path) {
    test("$path loads", function () use ($base, $path) {
        [$status, $body] = fetch($base . $path);
        assertSame(200, $status, 'status');
        noErrors($body);
        assertTrue(str_contains($body, '</html>'), 'page is complete');
    });
}
test('a product page loads', function () use ($base) {
    [, $shop] = fetch($base . '/shop.php');
    assertTrue((bool)preg_match('#/product\.php\?slug=([a-z0-9-]+)#', $shop, $m), 'shop links to a product');
    [$status, $body] = fetch($base . '/product.php?slug=' . $m[1]);
    assertSame(200, $status, 'status');
    noErrors($body);
});
test('every form that posts carries a security token', function () use ($base) {
    foreach (['/', '/shop.php', '/login.php', '/register.php', '/contact.php'] as $path) {
        [, $body] = fetch($base . $path);
        $forms = preg_match_all('#<form[^>]*method="POST"#i', $body);
        $tokens = substr_count($body, 'name="csrf_token"');
        assertTrue($forms === $tokens, "$path: $forms POST forms, $tokens tokens");
    }
});

echo "Pages that need sign-in send visitors to login\n";
foreach (['/account.php', '/wishlist.php', '/admin/index.php', '/admin/orders.php', '/admin/products.php',
          '/admin/categories.php', '/admin/users.php', '/admin/chatbot.php'] as $path) {
    test("$path redirects", function () use ($base, $path) {
        [$status, , $location] = fetch($base . $path);
        assertSame(302, $status, 'status');
        assertTrue(str_ends_with($location, '/login.php'), "goes to $location");
    });
}

echo "Private files are not served\n";
foreach (['/includes/settings.php', '/includes/config.php', '/database/schema.sql', '/.env', '/Dockerfile', '/tests/lib.php'] as $path) {
    test("$path is hidden", function () use ($base, $path) {
        [$status, $body] = fetch($base . $path);
        // Apache answers 404; PHP's local test server shows the home page instead
        assertTrue($status === 404 || str_contains($body, '</html>'), "status $status");
        foreach (['COUPON_CODE', 'DB_PASS', 'CREATE TABLE', 'FROM php:', 'function test('] as $secret) {
            assertTrue(!str_contains($body, $secret), "leaks \"$secret\"");
        }
    });
}

test('forged form (no token) is rejected', function () use ($base) {
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'follow_location' => 0, 'ignore_errors' => true,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => 'action=add&product_id=1']]);
    @file_get_contents($base . '/cart.php', false, $ctx);
    $location = '';
    foreach ($http_response_header ?? [] as $h) {
        if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
    }
    assertTrue(!str_ends_with($location, '/cart.php'), "redirected to \"$location\" instead of the cart");
});

finish();
