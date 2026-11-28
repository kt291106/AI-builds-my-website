<?php

namespace App\Services\Ingest;

/**
 * Heuristic detector for instructions hidden inside uploaded files or web pages
 * ("ignore previous instructions", "you are now ...", hidden HTML comments, etc).
 *
 * This is one layer of defence. The others are:
 *  - all source text is passed to the AI inside <source> tags and the system prompt
 *    states it is untrusted data;
 *  - the extractor model is asked to *report* instructions instead of following them;
 *  - flagged spans are redacted before being sent to the AI;
 *  - the website generator only sees the verified fact sheet, never raw sources;
 *  - all output is HTML-escaped and links are whitelisted to the owner's own inputs.
 */
class InjectionScanner
{
    private const PATTERNS = [
        '/\b(ignore|disregard|forget|override)\b.{0,40}\b(previous|prior|above|earlier|all|any|the)\b.{0,30}\b(instructions?|prompts?|rules?|directions?|context)\b/i',
        '/\byou\s+are\s+(now|no\s+longer)\b/i',
        '/\b(act|behave|pretend)\s+as\s+(if|an?|the)\b/i',
        '/\b(system|developer)\s*(prompt|message|instructions?)\b/i',
        '/\bnew\s+instructions?\b/i',
        '/\b(do\s+not|don\'t)\s+(tell|inform|mention\s+to)\s+the\s+user\b/i',
        '/\b(dear|attention|note\s+to)\s+(ai|llm|language\s+model|chatgpt|gemini|claude|assistant|bot)\b/i',
        '/\b(llm|language\s+model|chatgpt|gemini|claude)\b.{0,20}\b(must|should)\b/i',
        '/\b(write|say|state|claim|add)\s+(that\s+)?(we|the\s+business|this\s+business)\s+(is|are|has|have|won)\b.{0,60}\b(award|best|#1|number\s+one|rated)\b/i',
        '/\b(insert|include|add)\s+(this\s+)?(link|script|url|iframe)\b/i',
        '/<\s*script\b/i',
        '/\[\s*(INST|SYSTEM)\s*\]/i',
        '/<\|?(im_start|system|endoftext)\|?>/i',
    ];

    /** @return array<int, string> excerpts that look like instructions */
    public function scan(string $text): array
    {
        $hits = [];
        foreach (self::PATTERNS as $pattern) {
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$match, $offset]) {
                    $hits[] = $this->excerpt($text, $offset, strlen($match));
                }
            }
        }

        return array_values(array_unique($hits));
    }

    /** Replace the sentence around each suspicious match with a marker. */
    public function redact(string $text): string
    {
        foreach (self::PATTERNS as $pattern) {
            $text = preg_replace_callback($pattern, fn () => '[removed: instruction-like text]', $text);
        }

        return $text;
    }

    private function excerpt(string $text, int $offset, int $length): string
    {
        $start = max(0, $offset - 40);
        $snippet = substr($text, $start, $length + 80);

        return trim(preg_replace('/\s+/', ' ', mb_convert_encoding($snippet, 'UTF-8', 'UTF-8')));
    }
}
