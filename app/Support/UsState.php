<?php

namespace App\Support;

/** US state codes, and the state a ZIP code belongs to. */
class UsState
{
    public const NAMES = [
        'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California',
        'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware', 'DC' => 'District of Columbia',
        'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois',
        'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana',
        'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
        'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada',
        'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York',
        'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon',
        'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina', 'SD' => 'South Dakota',
        'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia',
        'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
        'PR' => 'Puerto Rico', 'VI' => 'U.S. Virgin Islands', 'GU' => 'Guam',
    ];

    /** First three ZIP digits, inclusive ranges. Exceptions are in ZIP_EXCEPTIONS. */
    protected const ZIP_RANGES = [
        [5, 5, 'NY'], [6, 7, 'PR'], [8, 8, 'VI'], [9, 9, 'PR'], [10, 27, 'MA'], [28, 29, 'RI'],
        [30, 38, 'NH'], [39, 49, 'ME'], [50, 54, 'VT'], [55, 55, 'MA'], [56, 59, 'VT'], [60, 69, 'CT'],
        [70, 89, 'NJ'], [100, 149, 'NY'], [150, 196, 'PA'], [197, 199, 'DE'], [200, 200, 'DC'],
        [201, 201, 'VA'], [202, 205, 'DC'], [206, 219, 'MD'], [220, 246, 'VA'], [247, 268, 'WV'],
        [270, 289, 'NC'], [290, 299, 'SC'], [300, 319, 'GA'], [320, 349, 'FL'], [350, 369, 'AL'],
        [370, 385, 'TN'], [386, 397, 'MS'], [398, 399, 'GA'], [400, 427, 'KY'], [430, 459, 'OH'],
        [460, 479, 'IN'], [480, 499, 'MI'], [500, 528, 'IA'], [530, 549, 'WI'], [550, 567, 'MN'],
        [570, 577, 'SD'], [580, 588, 'ND'], [590, 599, 'MT'], [600, 629, 'IL'], [630, 658, 'MO'],
        [660, 679, 'KS'], [680, 693, 'NE'], [700, 714, 'LA'], [716, 729, 'AR'], [730, 732, 'OK'],
        [733, 733, 'TX'], [734, 749, 'OK'], [750, 799, 'TX'], [800, 816, 'CO'], [820, 831, 'WY'],
        [832, 838, 'ID'], [840, 847, 'UT'], [850, 865, 'AZ'], [870, 884, 'NM'], [885, 885, 'TX'],
        [889, 898, 'NV'], [900, 961, 'CA'], [967, 968, 'HI'], [969, 969, 'GU'], [970, 979, 'OR'],
        [980, 994, 'WA'], [995, 999, 'AK'],
    ];

    protected const ZIP_EXCEPTIONS = ['06390' => 'NY', '83414' => 'WY'];

    /** "Georgia", "ga" or "GA" → "GA"; null when it is not a US state. */
    public static function code(?string $value): ?string
    {
        $value = trim((string) $value, " \t\n\r.");

        if (isset(self::NAMES[strtoupper($value)])) {
            return strtoupper($value);
        }

        $code = array_search(mb_strtolower($value), array_map('mb_strtolower', self::NAMES), true);

        return $code === false ? null : $code;
    }

    /** The code when it is a US state, otherwise the text as typed; null when blank. */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : (self::code($value) ?? $value);
    }

    public static function fromZip(?string $zip): ?string
    {
        if (! preg_match('/^(\d{5})(?:-\d{4})?$/', trim((string) $zip), $m)) {
            return null;
        }

        if (isset(self::ZIP_EXCEPTIONS[$m[1]])) {
            return self::ZIP_EXCEPTIONS[$m[1]];
        }

        $prefix = (int) substr($m[1], 0, 3);
        foreach (self::ZIP_RANGES as [$from, $to, $state]) {
            if ($prefix >= $from && $prefix <= $to) {
                return $state;
            }
        }

        return null;
    }

    /** Reads the end of an address: "…, GA 31701", or a bare "31701". */
    public static function fromAddress(?string $address): ?string
    {
        $address = trim((string) $address);

        if (preg_match('/[\s,]([A-Z]{2})[\s,]+\d{5}(?:-\d{4})?$/', $address, $m) && isset(self::NAMES[$m[1]])) {
            return $m[1];
        }

        // Spreadsheets drop the leading zero of New England ZIP codes: 1609 is 01609.
        if (preg_match('/^\d{4}$/', $address)) {
            return self::fromZip('0'.$address);
        }

        return preg_match('/(?:^|[\s,])(\d{5}(?:-\d{4})?)$/', $address, $m) ? self::fromZip($m[1]) : null;
    }
}
