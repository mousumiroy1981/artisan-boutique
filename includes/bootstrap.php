<?php
/**
 * Loaded first by every page: settings, session, database, shared functions,
 * and protection against forged form submissions.
 */
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Classes load on first use from includes/Repo (database access)
// and includes/Service (shop rules)
spl_autoload_register(function (string $class): void {
    foreach (['Repo', 'Service'] as $dir) {
        $file = __DIR__ . "/{$dir}/" . basename($class) . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

// Every POST form must carry the session's CSRF token (see csrfField()).
// The public chatbot (/chatbot.php) is exempt: it only reads data and answers in JSON.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_SERVER['SCRIPT_NAME'] ?? '') !== '/chatbot.php'
    && !verifyCsrf()) {
    setFlash('Your session expired or the form was out of date. Please try again.', 'error');
    redirectBack();
}
