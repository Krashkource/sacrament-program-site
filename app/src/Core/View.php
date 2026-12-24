<?php
declare(strict_types=1);

namespace SPM\Core;

/**
 * Minimal PHP template renderer.
 *
 * Templates live in app/templates and receive their variables as locals.
 * Every value printed in a template must go through e() (HTML-escaped).
 */
final class View
{
    /** Render a template, optionally inside a layout that prints $content. */
    public static function render(string $template, array $vars = [], ?string $layout = null): string
    {
        $content = self::capture($template, $vars);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, $vars + ['content' => $content]);
    }

    public static function capture(string $template, array $vars): string
    {
        $file = SPM_APP . '/templates/' . $template . '.php';
        if (!preg_match('#^[a-z0-9/_-]+$#', $template) || !is_file($file)) {
            throw new \RuntimeException("Template not found: $template");
        }
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
