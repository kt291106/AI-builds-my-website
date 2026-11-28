<?php

namespace App\Services\Build;

/** Small helpers for comparing facts from different sources. */
class Normalize
{
    public static function digits(string $s): string
    {
        return preg_replace('/\D/', '', $s);
    }

    /** Compare phones by their last 10 digits so +91 98xxx and 098xxx match. */
    public static function phone(string $s): string
    {
        $d = self::digits($s);

        return strlen($d) > 10 ? substr($d, -10) : $d;
    }

    public static function text(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);

        return trim($s);
    }

    public static function key(string $field, string $value): string
    {
        return match ($field) {
            'phone' => self::phone($value),
            'email' => mb_strtolower(trim($value)),
            'website' => preg_replace('#^(https?://)?(www\.)?#', '', rtrim(mb_strtolower(trim($value)), '/')),
            default => self::text($value),
        };
    }

    /** Two values refer to the same thing (e.g. a short and a long form of an address). */
    public static function same(string $field, string $a, string $b): bool
    {
        $ka = self::key($field, $a);
        $kb = self::key($field, $b);
        if ($ka === $kb) {
            return true;
        }
        if (in_array($field, ['address', 'hours', 'owner_name'], true)) {
            if ($ka !== '' && $kb !== '' && (str_contains($ka, $kb) || str_contains($kb, $ka))) {
                return true;
            }
            similar_text($ka, $kb, $pct);

            return $pct >= 88;
        }

        return false;
    }

    /**
     * Find phone numbers in free text (Indian + international formats).
     * $needContext: on scraped web pages long numbers are often IDs or timestamps, so we
     * only accept numbers in tel: links or right after words like "call" / "phone".
     */
    public static function findPhones(string $text, bool $needContext = false): array
    {
        preg_match_all('/(?<![\d\w])(?:\+?\d{1,3}[\s\-.]?)?(?:\(?\d{2,5}\)?[\s\-.]?)?\d{3,5}[\s\-.]?\d{3,5}(?![\d\w])/', $text, $m, PREG_OFFSET_CAPTURE);

        return collect($m[0])
            ->filter(function ($match) use ($text, $needContext) {
                [$p, $offset] = $match;
                if (! $needContext) {
                    return true;
                }
                $before = mb_strtolower(substr($text, max(0, $offset - 40), min(40, $offset)));

                return (bool) preg_match('/(tel:|call|phone|ph\.?|mobile|mob\.?|contact|whatsapp|helpline|toll[\s-]?free|landline|☎|📞)[^\d]{0,15}$/u', $before);
            })
            ->map(fn ($match) => trim($match[0]))
            ->filter(fn ($p) => ($n = strlen(self::digits($p))) >= 10 && $n <= 13)
            // Skip things that look like years ranges, prices, dates.
            ->reject(fn ($p) => preg_match('/^(19|20)\d{2}\s*[-–]\s*(19|20)\d{2}$/', $p))
            ->filter(fn ($p) => self::plausiblePhone($p))
            ->unique(fn ($p) => self::phone($p))
            ->values()->all();
    }

    /** Reject 10-digit numbers that can't be Indian phones (IDs, timestamps). */
    public static function plausiblePhone(string $p): bool
    {
        $d = self::digits($p);
        $hasPrefix = str_starts_with(trim($p), '+') || str_starts_with($d, '0') || strlen($d) > 10;
        if ($hasPrefix) {
            return true; // international / STD format: trust it
        }

        // Bare 10 digits: Indian mobiles start 6-9; toll-free starts 1800/1860.
        return (bool) preg_match('/^([6-9]\d{9}|18[06]0\d{6,7})$/', $d);
    }

    public static function findEmails(string $text): array
    {
        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m);

        return collect($m[0])->map(fn ($e) => mb_strtolower($e))->unique()->values()->all();
    }

    /** Fraction of the value's significant words that appear in the text. */
    public static function coverage(string $value, string $text): float
    {
        $words = collect(explode(' ', self::text($value)))->filter(fn ($w) => mb_strlen($w) > 2 || is_numeric($w))->unique();
        if ($words->isEmpty()) {
            return 1.0;
        }
        $hay = ' '.self::text($text).' ';
        $hits = $words->filter(fn ($w) => str_contains($hay, ' '.$w.' ') || str_contains($hay, $w))->count();

        return $hits / $words->count();
    }
}
