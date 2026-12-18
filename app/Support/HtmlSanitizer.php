<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitiser for editor HTML.
 *
 * Document content is rendered back into the browser, so anything stored must be
 * safe. Only the tags/attributes the Quill toolbar can produce survive; everything
 * else (scripts, event handlers, styles, links with javascript: URLs, ...) is removed.
 * Production note: a maintained library such as HTML Purifier would be preferable.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'h1', 'h2', 'h3', 'ol', 'ul', 'li', 'blockquote', 'pre', 'code', 'span',
    ];

    /** Attributes allowed per tag (Quill 2 uses data-list on <li> for bullet vs ordered). */
    private const ALLOWED_ATTRIBUTES = [
        'li' => ['data-list'],
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root') ?? $dom->documentElement;
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        // Iterate over a static copy because we mutate the tree.
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                    $child->parentNode->removeChild($child);
                    continue;
                }

                self::walk($child);

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Unwrap unknown tags but keep their (already cleaned) text content.
                    while ($child->firstChild) {
                        $child->parentNode->insertBefore($child->firstChild, $child);
                    }
                    $child->parentNode->removeChild($child);
                    continue;
                }

                $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $keep = in_array($attr->name, $allowed, true)
                        && preg_match('/^(bullet|ordered)$/', $attr->value);
                    if (! $keep) {
                        $child->removeAttribute($attr->name);
                    }
                }
            } elseif ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $child->parentNode->removeChild($child);
            }
        }
    }
}
