<?php
/**
 * Global template helpers. Loaded by the front controller.
 */
declare(strict_types=1);

use SPM\Core\Csrf;
use SPM\Core\Request;
use SPM\Core\Config;

/** HTML-escape any value for output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Public URL for a path inside the application, e.g. url('/program/2026-12-13'). */
function url(string $path = '/'): string
{
    return Request::basePath() . '/' . ltrim($path, '/');
}

/** URL inside the hidden admin area. */
function admin_url(string $path = ''): string
{
    return url('/' . Config::adminPath() . ($path === '' ? '/' : '/' . ltrim($path, '/')));
}

/** URL of a file under public/assets, with a version stamp for cache busting. */
function asset(string $path): string
{
    $file = SPM_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : SPM_VERSION;
    return url('/assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Hidden CSRF field for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Format a Y-m-d date as "December 13, 2026". */
function long_date(?string $ymd): string
{
    if (!$ymd) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10));
    return $d ? $d->format('F j, Y') : '';
}

/** Format a Y-m-d date as "Dec 13, 2026". */
function short_date(?string $ymd): string
{
    if (!$ymd) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10));
    return $d ? $d->format('M j, Y') : '';
}

/** Format a Y-m-d date as "June 2027". */
function month_year(?string $ymd): string
{
    if (!$ymd) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10));
    return $d ? $d->format('F Y') : '';
}

/** Render a partial template. */
function partial(string $template, array $vars = []): string
{
    return \SPM\Core\View::capture($template, $vars);
}
