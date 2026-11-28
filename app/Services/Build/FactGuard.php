<?php

namespace App\Services\Build;

/**
 * Last line of defence for the golden rule: scans the generated copy for numbers
 * and claims that are not backed by the fact sheet and warns the owner in the editor.
 */
class FactGuard
{
    private const CLAIMS = [
        'best', 'award', 'award-winning', '#1', 'number one', 'no. 1', 'leading', 'top-rated', 'top rated',
        'trusted by', 'certified', 'guaranteed', 'guarantee', 'years of experience', 'experienced', 'famous',
        'renowned', 'premier', 'finest', 'world-class', 'cheapest', 'lowest price', 'rated', 'stars', 'reviews',
        'happy customers', 'satisfied customers', 'since', 'established', 'organic', 'licensed', 'free delivery',
        'free home delivery', 'authentic', 'handmade', 'homemade', 'fresh daily',
    ];

    /** @return array<string, string[]> section => warnings */
    /** @param  string  $ownerText  extra text the owner typed themselves (trusted, e.g. a change request) */
    public function check(array $content, array $facts, string $ownerText = ''): array
    {
        $factText = mb_strtolower(json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).' '.$ownerText);
        $factDigits = $factText;
        $warnings = [];

        foreach (['hero', 'about', 'services', 'highlights', 'contact', 'seo'] as $section) {
            $texts = $this->strings($content[$section] ?? []);
            $copy = implode(' ', $texts);
            $lower = mb_strtolower($copy);
            $found = [];

            preg_match_all('/\d[\d,.]*/', $copy, $m);
            foreach (array_unique($m[0]) as $num) {
                $plain = rtrim(str_replace(',', '', $num), '.');
                if ($plain !== '' && ! str_contains(str_replace(',', '', $factDigits), $plain)) {
                    $found[] = "mentions \"{$num}\", which isn't in your sources";
                }
            }

            foreach (self::CLAIMS as $claim) {
                $pattern = '/(?<![\p{L}])'.preg_quote($claim, '/').'(?![\p{L}])/u';
                if (preg_match($pattern, $lower) && ! preg_match($pattern, $factText)) {
                    $found[] = "says \"{$claim}\" — only keep this if it's true";
                }
            }

            if ($found) {
                $warnings[$section] = array_values(array_unique($found));
            }
        }

        return $warnings;
    }

    private function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }
        if (! is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $k => $v) {
            // Prices/names/contact details are copied from facts by code, not written by AI.
            if (in_array($k, ['price', 'name', 'phones', 'emails', 'address', 'hours', 'images'], true)) {
                continue;
            }
            array_push($out, ...$this->strings($v));
        }

        return $out;
    }
}
