<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

class HtmlSanitizer
{
    /**
     * Tags that must be stripped completely along with their descendants.
     *
     * @var list<string>
     */
    private const FORBIDDEN_TAGS = [
        'script',
        'iframe',
        'object',
        'embed',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'meta',
        'link',
        'base',
    ];

    /**
     * Attributes containing URLs that must use safe schemes.
     *
     * @var list<string>
     */
    private const URL_ATTRIBUTES = ['href', 'src', 'action'];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><body>'.$html.'</body>',
            LIBXML_HTML_NOIMPLIED | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return '';
        }

        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body instanceof DOMElement) {
            return '';
        }

        foreach (self::FORBIDDEN_TAGS as $tag) {
            $nodes = iterator_to_array($document->getElementsByTagName($tag));
            foreach ($nodes as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        $elements = iterator_to_array($document->getElementsByTagName('*'));
        foreach ($elements as $element) {
            if (! $element instanceof DOMElement || ! $element->hasAttributes()) {
                continue;
            }

            $attributesToRemove = [];
            foreach ($element->attributes as $attribute) {
                $name = strtolower($attribute->nodeName);
                if (str_starts_with($name, 'on') || $name === 'srcdoc') {
                    $attributesToRemove[] = $attribute->nodeName;

                    continue;
                }

                if (in_array($name, self::URL_ATTRIBUTES, true) && ! self::isSafeUrl($attribute->nodeValue ?? '')) {
                    $attributesToRemove[] = $attribute->nodeName;
                }
            }

            foreach ($attributesToRemove as $attributeName) {
                $element->removeAttribute($attributeName);
            }
        }

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private static function isSafeUrl(string $url): bool
    {
        $normalized = strtolower(trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $url)));
        if ($normalized === '') {
            return true;
        }

        if (str_starts_with($normalized, 'javascript:') || str_starts_with($normalized, 'vbscript:')) {
            return false;
        }

        if (str_starts_with($normalized, 'data:') && ! str_starts_with($normalized, 'data:image/')) {
            return false;
        }

        return true;
    }
}
