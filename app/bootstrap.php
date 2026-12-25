<?php
/**
 * Application bootstrap.
 *
 * Loads the autoloader, configuration and error handling. Included by public/index.php,
 * public/setup.php and the test runner. Nothing here produces output.
 *
 * "SPM" (sacrament program manager) is the short prefix used in the code for namespaces and constants.
 *
 * @package SPM (sacrament-program-site)
 */

declare(strict_types=1);

define('SPM_ROOT', dirname(__DIR__));
define('SPM_APP', __DIR__);
define('SPM_VERSION', '2.1.2');
/** Product name and copyright holder, shown in the footer, installer and About page. */
define('SPM_NAME', 'sacrament-program-site');
define('SPM_AUTHOR', 'Jake Bradley');
define('SPM_SOURCE_URL', 'https://github.com/Krashkource/sacrament-program-site');

// --- Autoloader: namespace SPM\X\Y -> app/src/X/Y.php -------------------------------
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'SPM\\')) {
        return;
    }
    $file = SPM_APP . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Dompdf (bundled, packaged release with its own autoloader) is loaded lazily by the PDF service.

// --- Errors: never shown to visitors; logged to storage/logs ---------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', SPM_ROOT . '/storage/logs/php-errors.log');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e): void {
    error_log('[SPM] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Something went wrong</title>'
        . '<p style="font-family:system-ui;margin:3rem auto;max-width:32rem">Something went wrong. '
        . 'Please try again in a moment.</p>';
});

mb_internal_encoding('UTF-8');
