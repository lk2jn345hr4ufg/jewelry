<?php

namespace App\Support;

/**
 * Sanitizer for long-form article bodies.
 *
 * Wider allowlist than HtmlSanitizer (which guards short coupon text) because
 * blog posts legitimately need headings, quotes, images and tables. Article
 * bodies are rendered unescaped, so everything written to Post::$body must
 * pass through here.
 */
class ArticleHtml
{
    protected const ALLOWED = '<p><br><strong><em><u><b><i><ul><ol><li><a>'
        .'<h2><h3><h4><blockquote><figure><figcaption><img><hr><table><thead><tbody><tr><th><td><code><pre>';

    public static function clean(?string $html): ?string
    {
        if (blank($html)) {
            return null;
        }

        // Remove these whole, bodies included — strip_tags would leave the
        // script or stylesheet contents behind as visible text.
        $html = preg_replace('~<(script|style|iframe|object|embed)\b[^>]*>.*?</\1\s*>~is', '', $html);
        $html = preg_replace('~<(script|style|iframe|object|embed)\b[^>]*>.*~is', '', (string) $html);

        $clean = strip_tags((string) $html, self::ALLOWED);

        // Links: keep href only, and only schemes we trust.
        $clean = preg_replace_callback('/<a\b[^>]*>/i', function ($m) {
            if (preg_match('/href\s*=\s*["\']([^"\']*)["\']/i', $m[0], $h)) {
                $url = trim($h[1]);
                if (preg_match('~^(https?:)?//~i', $url) || str_starts_with($url, '/') || str_starts_with($url, '#')) {
                    $internal = str_starts_with($url, '/') || str_starts_with($url, '#');

                    return '<a href="'.htmlspecialchars($url, ENT_QUOTES).'"'
                        .($internal ? '' : ' rel="nofollow noopener" target="_blank"').'>';
                }
            }

            return '<a>';
        }, $clean);

        // Images: keep src and alt, and only http(s) or root-relative sources.
        $clean = preg_replace_callback('/<img\b[^>]*>/i', function ($m) {
            if (! preg_match('/src\s*=\s*["\']([^"\']*)["\']/i', $m[0], $s)) {
                return '';
            }
            $src = trim($s[1]);
            if (! preg_match('~^(https?:)?//~i', $src) && ! str_starts_with($src, '/')) {
                return '';
            }
            preg_match('/alt\s*=\s*["\']([^"\']*)["\']/i', $m[0], $a);

            return '<img src="'.htmlspecialchars($src, ENT_QUOTES).'" alt="'
                .htmlspecialchars($a[1] ?? '', ENT_QUOTES).'" loading="lazy">';
        }, $clean);

        // Everything else keeps its tag but loses its attributes.
        $clean = preg_replace(
            '/<(p|br|strong|em|u|b|i|ul|ol|li|h2|h3|h4|blockquote|figure|figcaption|hr|table|thead|tbody|tr|th|td|code|pre)\b[^>]*>/i',
            '<$1>',
            $clean
        );

        return trim($clean) === '' ? null : $clean;
    }
}
