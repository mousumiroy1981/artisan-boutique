<?php
// Session cookie: not readable by JavaScript, not sent by other sites' forms,
// and HTTPS-only on the live site (Render forwards HTTPS as X-Forwarded-Proto).
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = ($_SERVER['HTTPS'] ?? '') === 'on'
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Never show internal error details (file paths, SQL) to visitors.
// The full error goes to the server log (Render: Logs tab) instead.
set_exception_handler(function (Throwable $e) {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<div style="font-family:sans-serif; padding:48px 20px; text-align:center;">'
        . 'Sorry, something went wrong on our side. Please try again, or '
        . '<a href="/index.php">return to the home page</a>.</div>';
});

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: '4000';
$dbName = getenv('DB_NAME') ?: 'test';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$geminiApiKey = getenv('GEMINI_API_KEY') ?: '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// TLS certificate bundle for TiDB Cloud. Render (Debian) has the default path;
// on a local Mac set DB_SSL_CA=/etc/ssl/cert.pem in .env.
$sslCa = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
if (file_exists($sslCa)) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
}

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    error_log('DB Error: ' . $e->getMessage());
    http_response_code(503);
    die('<div style="font-family:sans-serif; padding:48px 20px; text-align:center;">'
        . 'The shop is temporarily unavailable. Please try again in a few minutes.</div>');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
