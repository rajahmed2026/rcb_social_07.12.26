<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

final class MatchInfoSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'b', 'blockquote', 'br', 'caption', 'code', 'col', 'colgroup', 'del', 'div',
        'em', 'font', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'li', 'ol',
        'p', 'pre', 's', 'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot',
        'th', 'thead', 'tr', 'u', 'ul',
    ];

    private const DROP_TAGS = [
        'button', 'embed', 'form', 'iframe', 'input', 'math', 'object', 'script', 'select',
        'style', 'svg', 'template', 'textarea',
    ];

    private const TAG_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'col' => ['span', 'width'],
        'font' => ['color', 'face', 'size'],
        'img' => ['src', 'alt', 'width', 'height'],
        'ol' => ['start', 'type'],
        'table' => ['width', 'border', 'cellpadding', 'cellspacing', 'align', 'bgcolor', 'bordercolor'],
        'td' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'bgcolor', 'bordercolor'],
        'th' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'scope', 'bgcolor', 'bordercolor'],
        'tr' => ['align', 'valign', 'bgcolor'],
    ];

    private const STYLE_PROPERTIES = [
        'border', 'border-bottom', 'border-collapse', 'border-color', 'border-left',
        'border-radius', 'border-right', 'border-spacing', 'border-style', 'border-top',
        'border-width', 'background-color', 'color', 'font-family', 'font-size', 'font-style', 'font-weight',
        'height', 'letter-spacing', 'line-height', 'margin', 'margin-bottom', 'margin-left',
        'margin-right', 'margin-top', 'max-width', 'min-width', 'padding', 'padding-bottom',
        'padding-left', 'padding-right', 'padding-top', 'table-layout', 'text-align',
        'text-decoration', 'text-indent', 'text-transform', 'vertical-align', 'white-space',
        'width', 'word-break',
    ];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="match-info-root">'
                    . $html
                    . '</div></body></html>',
                LIBXML_NONET | LIBXML_HTML_NODEFDTD
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (! $loaded) {
            throw new RuntimeException('Unable to parse Match Info HTML.');
        }

        $root = (new DOMXPath($document))->query('//*[@id="match-info-root"]')->item(0);

        if (! $root) {
            throw new RuntimeException('Unable to locate the Match Info HTML root.');
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output) !== '' ? trim($output) : null;
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->parentNode !== $parent) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $parent->removeChild($child);
                }

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            self::sanitizeChildren($child);
            self::sanitizeAttributes($child, $tag);

            if (in_array($tag, self::ALLOWED_TAGS, true)) {
                continue;
            }

            while ($child->firstChild) {
                $parent->insertBefore($child->firstChild, $child);
            }
            $parent->removeChild($child);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            ['class', 'dir', 'lang', 'style', 'title'],
            self::TAG_ATTRIBUTES[$tag] ?? []
        );
        $attributes = [];

        foreach ($element->attributes as $attribute) {
            $attributes[] = [$attribute->name, $attribute->value];
        }

        foreach ($attributes as [$name, $value]) {
            $name = strtolower($name);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($name);
                continue;
            }

            if ($name === 'style') {
                $style = self::sanitizeStyle($value);
                $style === '' ? $element->removeAttribute('style') : $element->setAttribute('style', $style);
                continue;
            }

            $value = trim($value);
            if ($name === 'class') {
                $element->setAttribute($name, trim((string) preg_replace('/[^a-zA-Z0-9 _-]/', '', $value)));
                continue;
            }

            if ($name === 'dir') {
                if (! in_array(strtolower($value), ['ltr', 'rtl', 'auto'], true)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'href' || $name === 'src') {
                if (! self::isSafeUrl($value, $name === 'href')) {
                    $element->removeAttribute($name);
                } else {
                    $element->setAttribute($name, $value);
                }
                continue;
            }

            if ($name === 'target') {
                if (! in_array($value, ['_blank', '_self'], true)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'rel') {
                $element->setAttribute($name, 'noopener noreferrer');
                continue;
            }

            if (in_array($name, ['align', 'valign'], true)) {
                if (! in_array(strtolower($value), ['left', 'center', 'right', 'justify', 'top', 'middle', 'bottom'], true)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if (in_array($name, ['bgcolor', 'bordercolor', 'color'], true)) {
                if (! self::isSafeColor($value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'face' && ! preg_match('/^[a-zA-Z0-9 ,_-]{1,80}$/', $value)) {
                $element->removeAttribute($name);
                continue;
            }

            if ($name === 'size' && ! in_array($value, ['1', '2', '3', '4', '5', '6', '7'], true)) {
                $element->removeAttribute($name);
                continue;
            }

            if (in_array($name, ['width', 'height'], true)) {
                if (! preg_match('/^\d+(?:%|px)?$/i', $value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if (in_array($name, ['border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'span', 'start'], true)) {
                $minimum = in_array($name, ['border', 'cellpadding', 'cellspacing', 'start'], true) ? 0 : 1;
                if (! ctype_digit($value) || (int) $value < $minimum || (int) $value > 100) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'type' && ! in_array($value, ['1', 'a', 'A', 'i', 'I'], true)) {
                $element->removeAttribute($name);
            }

            if ($name === 'scope' && ! in_array($value, ['row', 'col', 'rowgroup', 'colgroup'], true)) {
                $element->removeAttribute($name);
            }
        }

        foreach (['bgcolor' => 'background-color', 'bordercolor' => 'border-color', 'color' => 'color'] as $attribute => $property) {
            $value = $element->getAttribute($attribute);
            if ($value === '' || ! self::isSafeColor($value)) {
                continue;
            }

            $style = $element->getAttribute('style');
            if (! preg_match('/(?:^|;)\s*' . preg_quote($property, '/') . '\s*:/i', $style)) {
                $style = trim($style . '; ' . $property . ': ' . $value, '; ');
                $element->setAttribute('style', self::sanitizeStyle($style));
            }
            $element->removeAttribute($attribute);
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function sanitizeStyle(string $style): string
    {
        $safe = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);

            if ($property === 'background') {
                if (! self::isSafeColor($value)) {
                    continue;
                }
                $property = 'background-color';
            }

            if (! in_array($property, self::STYLE_PROPERTIES, true)
                || preg_match('/(?:url|expression|javascript|vbscript|@import|behavior|[<>\\\\])/i', $value)
                || ! preg_match('/^[#\w\s.,%()+\-\/\'"]+$/u', $value)) {
                continue;
            }

            $safe[] = $property . ': ' . $value;
        }

        return implode('; ', $safe);
    }

    private static function isSafeColor(string $value): bool
    {
        return (bool) preg_match(
            '/^(?:#[0-9a-f]{3,8}|[a-z]{3,20}|(?:rgb|rgba|hsl|hsla)\([\d\s.,%+\/-]+\))$/i',
            trim($value)
        );
    }

    private static function isSafeUrl(string $url, bool $allowAnchor): bool
    {
        if ($url === '') {
            return false;
        }

        if ($allowAnchor && str_starts_with($url, '#')) {
            return true;
        }

        return (bool) preg_match('/^(?:https?:\/\/|mailto:|tel:|\/|\.\/|\.\.\/)/i', $url);
    }
}
