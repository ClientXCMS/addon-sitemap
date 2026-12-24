<?php

namespace App\Addons\SiteMap\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A sitemap is a sitemap and nothing else: a <urlset> or <sitemapindex> in the sitemap namespace, with the usual
 * extensions (image, video, news, and xhtml:link alternates for hreflang). Anything a browser could render as a
 * page or transform (XHTML elements, stylesheets, scripts, DOCTYPE...) is refused.
 */
class ValidXML implements ValidationRule
{
    public const SITEMAP_NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public const XHTML_NS = 'http://www.w3.org/1999/xhtml';

    private const EXTENSION_NS = [
        'http://www.google.com/schemas/sitemap-image/1.1',
        'http://www.google.com/schemas/sitemap-video/1.1',
        'http://www.google.com/schemas/sitemap-news/0.9',
    ];

    private const SITEMAP_ELEMENTS = ['urlset', 'sitemapindex', 'url', 'sitemap', 'loc', 'lastmod', 'changefreq', 'priority'];

    public static function isSafeSitemap(mixed $value): bool
    {
        if (! is_string($value) || trim($value) === '' || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $value)) {
            return false;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument;
            if (! $dom->loadXML($value, LIBXML_NONET | LIBXML_NOBLANKS)) {
                return false;
            }
            $root = $dom->documentElement;
            if (! $root || $root->namespaceURI !== self::SITEMAP_NS || ! in_array($root->localName, ['urlset', 'sitemapindex'], true) || $dom->doctype !== null) {
                return false;
            }
            foreach ((new \DOMXPath($dom))->query('//node()') as $node) {
                if ($node instanceof \DOMProcessingInstruction || $node instanceof \DOMEntityReference) {
                    return false;
                }
                if ($node instanceof \DOMElement && ! self::isAllowedElement($node)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function isAllowedElement(\DOMElement $element): bool
    {
        $namespace = $element->namespaceURI;
        if ($namespace === self::SITEMAP_NS) {
            return in_array($element->localName, self::SITEMAP_ELEMENTS, true);
        }
        if ($namespace === self::XHTML_NS) {
            return $element->localName === 'link';
        }

        return in_array($namespace, self::EXTENSION_NS, true);
    }

    public function passes($attribute, $value)
    {
        return self::isSafeSitemap($value);
    }

    public function message()
    {
        return __('sitemap::admin.invalid');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes($attribute, $value)) {
            $fail($this->message());
        }
    }
}
