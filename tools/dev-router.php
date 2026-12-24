<?php
/**
 * Router for PHP's built-in web server (development only), mimicking public/.htaccess:
 *   SPM_DEV=1 php -S 127.0.0.1:8080 -t public tools/dev-router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (preg_match('#(^|/)\.#', $path)) {
    http_response_code(403);
    return true;
}
if (str_starts_with($path, '/assets/') && is_file(__DIR__ . '/../public' . $path) && !preg_match('/\.php/i', $path)) {
    return false; // serve the static file
}
if ($path === '/setup.php') {
    $_SERVER['SCRIPT_NAME'] = '/setup.php';
    require __DIR__ . '/../public/setup.php';
    return true;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../public/index.php';
