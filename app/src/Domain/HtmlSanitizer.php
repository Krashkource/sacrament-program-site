<?php
declare(strict_types=1);

namespace SPM\Domain;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Cleans announcement text from the editor down to the allowed formatting:
 * paragraphs, line breaks, bold, italic, underline, bulleted and numbered lists,
 * links (http, https, mailto, tel) and left/center alignment.
 *
 * Everything else (scripts, styles, event handlers, images, iframes, unknown tags and
 * attributes) is removed. Runs on the server when saving, so it protects the public
 * site even if someone bypasses the editor.
 */
final class HtmlSanitizer
{
    private const BLOCK = ['p', 'ol', 'ul', 'li'];
    private const INLINE = ['strong', 'em', 'u', 'a', 'br'];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'p', 'h2' => 'p', 'h3' => 'p'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'img', 'video', 'audio', 'form', 'input', 'button', 'select', 'textarea'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="root">' . $html . '</div></body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('root');
        if (!$root) {
            return '';
        }
        $out = self::cleanChildren($root);
        // Collapse empty paragraphs at the ends.
        $out = preg_replace('#^(<p>(<br>)?</p>)+|(<p>(<br>)?</p>)+$#', '', $out);
        return trim((string) $out);
    }

    private static function cleanChildren(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::cleanNode($child);
        }
        return $out;
    }

    private static function cleanNode(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
            return '';
        }
        $tag = self::RENAME[$tag] ?? $tag;
        // Quill marks underline/bold/italic with spans + classes sometimes; keep their text only.
        if (!in_array($tag, self::BLOCK, true) && !in_array($tag, self::INLINE, true)) {
            return self::cleanChildren($node);
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $attrs = '';
        if ($tag === 'a') {
            $href = trim((string) $node->getAttribute('href'));
            if (!preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
                return self::cleanChildren($node); // unsafe or relative link: keep text only
            }
            $attrs = ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '" target="_blank" rel="noopener noreferrer"';
        }
        if (in_array($tag, ['p', 'li'], true)) {
            $class = (string) $node->getAttribute('class');
            $style = strtolower((string) $node->getAttribute('style'));
            if (str_contains($class, 'ql-align-center') || preg_match('/text-align\s*:\s*center/', $style)) {
                $attrs = ' class="align-center"';
            }
        }
        if ($tag === 'ol' && $node->getElementsByTagName('li')->length > 0) {
            // Quill 2 writes bullet lists as <ol><li data-list="bullet">.
            $first = $node->getElementsByTagName('li')->item(0);
            if ($first instanceof DOMElement && $first->getAttribute('data-list') === 'bullet') {
                $tag = 'ul';
            }
        }
        $inner = self::cleanChildren($node);
        if ($tag === 'p' && trim(strip_tags($inner, '<br>')) === '' && $inner !== '<br>') {
            return '';
        }
        return "<$tag$attrs>$inner</$tag>";
    }

    /** Plain text version (for audit details and length checks). */
    public static function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ["\n", "\n", "\n"], $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
