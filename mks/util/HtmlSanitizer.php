<?php
// 富文本白名单清洗；DOM 不可用或解析失败时转义全文。
declare (strict_types = 1);

namespace mks\util;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'b', 'blockquote', 'br', 'caption', 'code', 'col', 'colgroup', 'dd', 'del',
        'details', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure', 'h1', 'h2', 'h3',
        'h4', 'h5', 'h6', 'hr', 'i', 'img', 'ins', 'li', 'ol', 'p', 'pre', 'q',
        's', 'span', 'strike', 'strong', 'sub', 'summary', 'sup', 'table', 'tbody',
        'td', 'tfoot', 'th', 'thead', 'time', 'tr', 'u', 'ul',
    ];

    private const DROP_SUBTREE = [
        'applet', 'audio', 'base', 'button', 'canvas', 'embed', 'form', 'frame',
        'frameset', 'head', 'iframe', 'input', 'link', 'math', 'meta', 'noembed',
        'noframes', 'noscript', 'object', 'option', 'plaintext', 'script', 'select',
        'source', 'style', 'svg', 'template', 'textarea', 'video', 'xmp',
    ];

    private const GLOBAL_ATTRIBUTES = ['class', 'title', 'dir', 'lang', 'style'];

    private const TAG_ATTRIBUTES = [
        'a'          => ['href', 'target', 'rel'],
        'blockquote' => ['cite'],
        'q'          => ['cite'],
        'img'        => ['src', 'alt', 'width', 'height'],
        'ol'         => ['start', 'reversed', 'type'],
        'ul'         => ['type'],
        'li'         => ['value'],
        'td'         => ['colspan', 'rowspan'],
        'th'         => ['colspan', 'rowspan'],
        'col'        => ['span', 'width'],
        'colgroup'   => ['span', 'width'],
        'table'      => ['border', 'cellpadding', 'cellspacing'],
        'time'       => ['datetime'],
        'details'    => ['open'],
    ];

    private const URL_ATTRIBUTES = ['href', 'src', 'cite'];

    private const STYLE_PROPERTIES = [
        'background-color', 'border', 'border-collapse', 'border-color', 'border-spacing',
        'border-style', 'border-width', 'bottom', 'clear', 'color', 'display', 'float',
        'font-family', 'font-size', 'font-style', 'font-weight', 'height', 'left',
        'line-height', 'list-style-type', 'margin', 'margin-bottom', 'margin-left',
        'margin-right', 'margin-top', 'max-height', 'max-width', 'min-height', 'min-width',
        'overflow', 'overflow-x', 'overflow-y', 'padding', 'padding-bottom', 'padding-left',
        'padding-right', 'padding-top', 'right', 'table-layout', 'text-align',
        'text-decoration', 'text-indent', 'top', 'vertical-align', 'white-space', 'width',
        'word-break', 'word-wrap',
    ];

    public static function clean(string $html): string
    {
        if ($html === '') {
            return '';
        }
        if (!class_exists(\DOMDocument::class)) {
            return self::escape($html);
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $source = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'
                . $html . '</body></html>';
            $loaded = $dom->loadHTML($source, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (!$loaded) {
                return self::escape($html);
            }
            $body = $dom->getElementsByTagName('body')->item(0);
            if (!$body instanceof \DOMElement) {
                return self::escape($html);
            }
            self::sanitizeChildren($body);
            $out = '';
            foreach ($body->childNodes as $node) {
                $out .= $dom->saveHTML($node);
            }
            return $out;
        } catch (\Throwable $e) {
            return self::escape($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public static function safeUrl(string $url): string
    {
        $url = trim($url);
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $decoded) ?? '';
        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $probe, $matches)) {
            return in_array(strtolower($matches[1]), ['http', 'https', 'mailto', 'tel'], true)
                ? $url
                : '';
        }
        return $url;
    }

    private static function escape(string $html): string
    {
        return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private static function sanitizeChildren(\DOMElement $parent): void
    {
        for ($i = 0; $i < $parent->childNodes->length;) {
            $node = $parent->childNodes->item($i);
            if ($node instanceof \DOMText) {
                $i++;
                continue;
            }
            if (!$node instanceof \DOMElement) {
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROP_SUBTREE, true)) {
                $parent->removeChild($node);
                continue;
            }
            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($node->firstChild !== null) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeAttributes($node, $tag);
            self::sanitizeChildren($node);
            $i++;
        }
    }

    private static function sanitizeAttributes(\DOMElement $element, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRIBUTES, self::TAG_ATTRIBUTES[$tag] ?? []);
        for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
            $attribute = $element->attributes->item($i);
            if (!$attribute instanceof \DOMAttr) {
                continue;
            }
            $name = strtolower($attribute->name);
            if (!in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);
                continue;
            }
            $value = $attribute->value;
            if (in_array($name, self::URL_ATTRIBUTES, true)) {
                $value = self::safeUrl($value);
                if ($value === '') {
                    $element->removeAttribute($attribute->name);
                    continue;
                }
            } elseif ($name === 'style') {
                $value = self::cleanStyle($value);
                if ($value === '') {
                    $element->removeAttribute($attribute->name);
                    continue;
                }
            } elseif ($name === 'target') {
                $value = strtolower(trim($value));
                if (!in_array($value, ['_blank', '_self'], true)) {
                    $element->removeAttribute($attribute->name);
                    continue;
                }
            } elseif ($name === 'rel') {
                continue;
            }
            $element->setAttribute($attribute->name, $value);
        }

        if ($tag === 'a') {
            $target = strtolower($element->getAttribute('target'));
            $element->setAttribute('rel', $target === '_blank' ? 'noopener noreferrer' : 'nofollow');
        }
    }

    private static function cleanStyle(string $style): string
    {
        $clean = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$property, $value] = $parts;
            $property = strtolower(trim($property));
            $value = trim($value);
            if (!in_array($property, self::STYLE_PROPERTIES, true) || $value === '') {
                continue;
            }
            $probe = preg_replace('/[\x00-\x20\x7f]+/', '', strtolower($value)) ?? '';
            if (str_contains($probe, '\\') || str_contains($probe, '/*')
                || preg_match('/[{}<>@]|\b(?:url|expression|javascript|behavior|binding|import)\b|\b(?:var|attr)\s*\(/i', $probe)) {
                continue;
            }
            $clean[] = $property . ':' . $value;
        }
        return implode(';', $clean);
    }
}
