<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Post;

/**
 * Structured data and canonical URLs for the public site.
 *
 * Everything here is deliberately conservative: when a value cannot be
 * verified from the record it is left out rather than guessed, because
 * invented structured data is worse than none.
 */
class BusinessSeo
{
    /** Imported addresses are often a bare ZIP, so a full address is the exception, not the rule. */
    public static function parseAddress(?string $address): ?array
    {
        $pattern = '/^(?<street>.+),\s*(?<city>[^,]+),\s*(?<state>[A-Z]{2})\s+(?<zip>\d{5}(?:-\d{4})?)$/u';

        if (! preg_match($pattern, trim((string) $address), $m)) {
            return null;
        }

        return [
            'street' => trim($m['street']),
            'city' => trim($m['city']),
            'state' => $m['state'],
            'zip' => $m['zip'],
        ];
    }

    /**
     * True when the city still has to be printed under the address line.
     *
     * A full address already ends in "City, ST 12345", so repeating the city
     * below it reads as "Aberdeen, SD 57401 / Aberdeen, SD".
     */
    public static function needsCityLine(?string $address): bool
    {
        return self::parseAddress($address) === null;
    }

    /**
     * JewelryStore data for a profile, or null when the address is too thin
     * to describe a real location.
     */
    public static function store(Business $business, string $url): ?array
    {
        $address = self::parseAddress($business->address);

        if ($address === null) {
            return null;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'JewelryStore',
            '@id' => $url.'#store',
            'name' => $business->name,
            'url' => $url,
            'description' => self::text($business->about, 300),
            'telephone' => self::phone($business->phone),
            'image' => $business->logo_url ?: null,
            'sameAs' => $business->website ?: null,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address['street'],
                'addressLocality' => $address['city'],
                'addressRegion' => $address['state'],
                'postalCode' => $address['zip'],
                'addressCountry' => 'US',
            ],
            'openingHoursSpecification' => self::hours($business->hours),
        ];

        if (is_numeric($business->lat) && is_numeric($business->lng)) {
            $data['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $business->lat,
                'longitude' => (float) $business->lng,
            ];
        }

        if ($rating = self::rating($business)) {
            $data['aggregateRating'] = $rating;
        }

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * Ratings are only marked up when approved reviews actually exist and are
     * shown on the page — Google requires the markup to match what a visitor sees.
     */
    protected static function rating(Business $business): ?array
    {
        $count = $business->approvedReviews()->count();

        if ($count < 1) {
            return null;
        }

        $average = $business->averageRating();

        if (! $average) {
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $average, 1),
            'reviewCount' => $count,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    /**
     * The same trail the visitor sees. The current page has no URL.
     *
     * @param array<int,array{label:string,url?:?string}> $crumbs in order, without Home
     */
    public static function breadcrumbs(array $crumbs): array
    {
        $list = [];

        foreach ([['label' => 'Home', 'url' => route('home')], ...array_values($crumbs)] as $crumb) {
            $list[] = array_filter([
                '@type' => 'ListItem',
                'position' => count($list) + 1,
                'name' => (string) $crumb['label'],
                'item' => $crumb['url'] ?? null,
            ]);
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * Self-referencing canonical.
     *
     * Query strings are dropped so that search and filter combinations do not
     * become separate URLs, with one exception: ?page=2 and beyond point at
     * themselves, or their content never gets indexed.
     */
    public static function canonical(): string
    {
        $page = (int) request()->query('page', 1);

        return $page > 1
            ? url()->current().'?page='.$page
            : url()->current();
    }

    // The two builders below live here and not in the templates because Blade
    // compiles a literal @context as its own directive and corrupts the JSON.

    public static function article(Post $post): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->summary(160),
            'datePublished' => ($post->published_at ?: $post->created_at)?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'author' => ['@type' => $post->author ? 'Person' : 'Organization', 'name' => $post->author ?: 'Gleamion.com'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Gleamion.com'],
            'mainEntityOfPage' => route('blog.show', $post),
            'image' => $post->cover_image ?: null,
        ]);
    }

    /** @param iterable<array{q:string,a:string}> $faq */
    public static function faq(iterable $faq): array
    {
        $questions = [];

        foreach ($faq as $item) {
            $questions[] = [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ];
        }

        return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $questions];
    }

    /** Safe to print between script tags: < and > are escaped. */
    public static function json(array $data): string
    {
        return json_encode(
            $data,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    }

    protected static function text(?string $value, int $limit): ?string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));

        if ($clean === '') {
            return null;
        }

        return mb_strlen($clean) > $limit ? mb_substr($clean, 0, $limit - 1).'…' : $clean;
    }

    /** E.164, or nothing — a malformed number in structured data is worse than none. */
    protected static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (strlen($digits) === 10) {
            $digits = '1'.$digits;
        }

        return preg_match('/^1\d{10}$/', $digits) ? '+'.$digits : null;
    }

    /**
     * Opening hours from the stored array.
     *
     * The 24/7 flag lives inside the hours array as always_open, set by the
     * admin form; day values are free text, so anything that is not a clean
     * "9:00 am – 6:00 pm" or "09:00 – 18:00" range is skipped rather than guessed at.
     */
    protected static function hours(?array $hours): array
    {
        if (empty($hours)) {
            return [];
        }

        $days = [
            'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday',
            'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday',
        ];

        if (! empty($hours['always_open'])) {
            return [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => array_values($days),
                'opens' => '00:00',
                'closes' => '23:59',
            ]];
        }

        $out = [];
        $time = '(\d{1,2}(?::\d{2})?\s*[ap]\.?m\.?|\d{1,2}:\d{2})';

        foreach ($days as $key => $day) {
            $value = trim((string) ($hours[$key] ?? ''));

            if ($value === '' || ! preg_match("/^{$time}\s*[–—-]\s*{$time}$/iu", $value, $m)) {
                continue; // closed, blank or free-form — leave it out
            }

            $opens = strtotime($m[1]);
            $closes = strtotime($m[2]);

            if ($opens === false || $closes === false) {
                continue;
            }

            $out[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $day,
                'opens' => date('H:i', $opens),
                'closes' => date('H:i', $closes),
            ];
        }

        return $out;
    }
}
