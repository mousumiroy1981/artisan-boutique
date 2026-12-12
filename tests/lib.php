<?php
/**
 * A very small test runner (no extra tools needed).
 * test('name', fn() => ...); then finish() prints a summary and sets the exit code.
 */
require_once __DIR__ . '/../includes/settings.php';

spl_autoload_register(function (string $class): void {
    foreach (['Repo', 'Service'] as $dir) {
        $file = __DIR__ . "/../includes/{$dir}/" . basename($class) . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

$GLOBALS['__tests'] = ['pass' => 0, 'fail' => 0];

function test(string $name, callable $fn): void {
    try {
        $fn();
        $GLOBALS['__tests']['pass']++;
        echo "  ok    {$name}\n";
    } catch (Throwable $e) {
        $GLOBALS['__tests']['fail']++;
        echo "  FAIL  {$name}\n        " . $e->getMessage() . "\n";
    }
}

function assertSame($expected, $actual, string $what = ''): void {
    if ($expected !== $actual) {
        throw new Exception(($what ? "$what: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assertTrue(bool $condition, string $what): void {
    if (!$condition) {
        throw new Exception("not true: $what");
    }
}

/** $fn must throw RuntimeException whose message contains $text. */
function assertThrows(string $text, callable $fn): void {
    try {
        $fn();
    } catch (RuntimeException $e) {
        if (!str_contains($e->getMessage(), $text)) {
            throw new Exception("wrong message: \"{$e->getMessage()}\" (wanted \"$text\")");
        }
        return;
    }
    throw new Exception("expected an error containing \"$text\"");
}

function finish(): void {
    ['pass' => $p, 'fail' => $f] = $GLOBALS['__tests'];
    echo "\n" . ($f ? "FAILED" : "PASSED") . ": $p passed, $f failed\n";
    exit($f ? 1 : 0);
}
