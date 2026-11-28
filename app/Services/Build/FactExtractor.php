<?php

namespace App\Services\Build;

use App\Models\Site;
use App\Models\Source;
use App\Services\Ai\GeminiClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Asks the AI to pull facts out of every usable source, then VERIFIES each fact
 * in plain PHP: a value is kept only if it can actually be found in the source it
 * cites. The AI proposes; the code decides.
 */
class FactExtractor
{
    public const SINGLE = ['phone', 'email', 'address', 'hours', 'website', 'year_founded', 'owner_name'];

    private const MAX_IMAGES = 6;

    private const MAX_IMAGE_BYTES = 4_000_000;

    /** @var Collection<int, Source> */
    private Collection $sources;

    private array $dropped = [];

    public function __construct(private GeminiClient $ai)
    {
    }

    public function run(Site $site): array
    {
        $this->sources = $site->sources()->usable()->get()
            ->filter(fn (Source $s) => $s->isImage() || filled($s->extracted_text))
            ->keyBy('id');
        $this->dropped = [];

        $images = $this->sources->filter->isImage()
            ->filter(fn (Source $s) => $s->size <= self::MAX_IMAGE_BYTES)
            ->take(self::MAX_IMAGES);
        $textSources = $this->sources->reject->isImage();
        $promptSources = $textSources->merge($images);

        $raw = ['category' => null, 'summary' => null, 'single' => [], 'services' => [], 'highlights' => []];

        if ($promptSources->isNotEmpty()) {
            $parts = [Prompts::extractRequest($site->business_name, $site->city, $promptSources)];
            foreach ($images as $img) {
                $parts[] = "Image for source {$img->id}:";
                $parts[] = ['mime' => $img->mime, 'data' => base64_encode(Storage::disk('local')->get($img->path))];
            }
            $data = $this->ai->json(Prompts::extractSystem(), $parts)['data'];
            $raw = $this->verify($data);
            $this->recordSuspicious($data['suspicious_instructions'] ?? []);
        }

        $this->mergeRegexFinds($raw);
        $raw['dropped'] = $this->dropped;

        $site->update(['raw_facts' => $raw, 'category' => $raw['category'] ?: $site->category]);

        return $raw;
    }

    private function verify(array $data): array
    {
        $out = [
            'category' => is_string($data['category'] ?? null) ? mb_substr($data['category'], 0, 60) : null,
            'summary' => null,
            'single' => [],
            'services' => [],
            'highlights' => [],
        ];

        $summary = $data['summary'] ?? null;
        if (is_array($summary) && filled($summary['text'] ?? null)) {
            $ids = $this->supported('summary', $summary['text'], $summary['source_ids'] ?? []);
            if ($ids) {
                $out['summary'] = ['value' => $summary['text'], 'source_ids' => $ids];
            }
        }

        foreach (self::SINGLE as $field) {
            foreach ((array) ($data['single'][$field] ?? []) as $item) {
                $value = is_array($item) ? trim((string) ($item['value'] ?? '')) : trim((string) $item);
                if ($value === '') {
                    continue;
                }
                if ($field === 'phone' && ! Normalize::plausiblePhone($value)) {
                    $this->dropped[] = ['field' => $field, 'value' => $value, 'reason' => 'Not a valid phone number'];

                    continue;
                }
                $ids = $this->supported($field, $value, is_array($item) ? ($item['source_ids'] ?? []) : []);
                if ($ids) {
                    $this->addValue($out['single'][$field], $field, $value, $ids);
                }
            }
        }

        foreach ((array) ($data['services'] ?? []) as $svc) {
            $name = trim((string) ($svc['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $ids = $this->supported('service', $name, $svc['source_ids'] ?? []);
            if (! $ids) {
                continue;
            }
            $desc = trim((string) ($svc['description'] ?? ''));
            if ($desc !== '' && ! $this->supported('description', $desc, $ids, fallbackAll: false)) {
                $desc = '';
            }
            $price = trim((string) ($svc['price'] ?? ''));
            $priceIds = $price !== '' ? $this->supported('price', $price, $ids) : [];

            $key = Normalize::text($name);
            $existing = collect($out['services'])->search(fn ($s) => Normalize::text($s['name']) === $key);
            if ($existing === false) {
                $out['services'][] = ['name' => $name, 'description' => $desc, 'prices' => [], 'source_ids' => $ids];
                $existing = array_key_last($out['services']);
            } else {
                $out['services'][$existing]['source_ids'] = array_values(array_unique([...$out['services'][$existing]['source_ids'], ...$ids]));
                $out['services'][$existing]['description'] = $out['services'][$existing]['description'] ?: $desc;
            }
            if ($priceIds) {
                $this->addValue($out['services'][$existing]['prices'], 'price', $price, $priceIds);
            }
        }

        foreach ((array) ($data['highlights'] ?? []) as $h) {
            $text = trim((string) (is_array($h) ? ($h['text'] ?? '') : $h));
            if ($text === '') {
                continue;
            }
            $ids = $this->supported('highlight', $text, is_array($h) ? ($h['source_ids'] ?? []) : []);
            if ($ids) {
                $out['highlights'][] = ['value' => $text, 'source_ids' => $ids];
            }
        }
        $out['highlights'] = array_slice($out['highlights'], 0, 8);

        return $out;
    }

    /**
     * Returns the ids of sources that really contain $value. If the cited ids don't,
     * we check the other sources (the model sometimes cites the wrong one).
     */
    private function supported(string $field, string $value, array $citedIds, bool $fallbackAll = true): array
    {
        $cited = collect($citedIds)->map(fn ($i) => (int) $i)->filter(fn ($i) => $this->sources->has($i));
        $ok = $cited->filter(fn ($id) => $this->sourceSupports($this->sources[$id], $field, $value));

        if ($ok->isEmpty() && $fallbackAll) {
            $ok = $this->sources->reject->isImage()->keys()->filter(fn ($id) => $this->sourceSupports($this->sources[$id], $field, $value));
        }

        if ($ok->isEmpty()) {
            $this->dropped[] = ['field' => $field, 'value' => $value, 'reason' => 'Not found in any source'];
        }

        return $ok->values()->all();
    }

    private function sourceSupports(Source $source, string $field, string $value): bool
    {
        if ($source->isImage()) {
            return true; // We can't verify text read from a photo here; the owner reviews it in the editor.
        }

        $text = (string) $source->extracted_text.' '.$source->url;

        return match ($field) {
            'phone' => strlen($p = Normalize::phone($value)) >= 8 && str_contains(Normalize::digits($text), $p),
            'email' => str_contains(mb_strtolower($text), mb_strtolower($value)),
            'website' => str_contains(mb_strtolower($text), explode('/', Normalize::key('website', $value))[0]),
            'year_founded' => preg_match('/\b'.preg_quote(Normalize::digits($value), '/').'\b/', $text) === 1,
            'price' => $this->priceInText($value, $text),
            'description', 'summary' => Normalize::coverage($value, $text) >= 0.5,
            default => Normalize::coverage($value, $text) >= 0.6,
        };
    }

    private function priceInText(string $price, string $text): bool
    {
        preg_match_all('/\d[\d,]*(?:\.\d+)?/', $price, $m);
        if (! $m[0]) {
            return Normalize::coverage($price, $text) >= 0.6; // e.g. "Free"
        }
        foreach ($m[0] as $num) {
            $plain = str_replace(',', '', $num);
            $pattern = '/(?<![\d])'.preg_quote($num, '/').'(?![\d])|(?<![\d,])'.preg_quote($plain, '/').'(?![\d])/';
            if (! preg_match($pattern, $text)) {
                return false;
            }
        }

        return true;
    }

    /** Deterministic backup: phone numbers and emails found by regex in the owner's sources. */
    private function mergeRegexFinds(array &$raw): void
    {
        foreach ($this->sources->reject->isImage() as $source) {
            $scraped = in_array($source->type, ['link', 'social', 'google', 'search'], true);
            foreach (Normalize::findPhones((string) $source->extracted_text, needContext: $scraped) as $phone) {
                $raw['single']['phone'] ??= [];
                $this->addValue($raw['single']['phone'], 'phone', $phone, [$source->id]);
            }
            foreach (Normalize::findEmails((string) $source->extracted_text) as $email) {
                $raw['single']['email'] ??= [];
                $this->addValue($raw['single']['email'], 'email', $email, [$source->id]);
            }
        }
    }

    private function addValue(?array &$list, string $field, string $value, array $ids): void
    {
        $list ??= [];
        foreach ($list as &$existing) {
            if (Normalize::same($field, $existing['value'], $value)) {
                $existing['source_ids'] = array_values(array_unique([...$existing['source_ids'], ...$ids]));
                // Prefer the longer, more complete form (e.g. with country code / full address).
                if (mb_strlen($value) > mb_strlen($existing['value'])) {
                    $existing['value'] = $value;
                }

                return;
            }
        }
        $list[] = ['value' => $value, 'source_ids' => array_values($ids)];
    }

    private function recordSuspicious(array $items): void
    {
        foreach ($items as $item) {
            $id = (int) ($item['source_id'] ?? 0);
            $excerpt = trim((string) ($item['excerpt'] ?? ''));
            if ($excerpt === '' || ! $this->sources->has($id)) {
                continue;
            }
            $source = $this->sources[$id];
            $flags = $source->injection_flags ?? [];
            $flags[] = 'AI noticed: '.mb_substr($excerpt, 0, 200);
            $source->update(['injection_flags' => array_values(array_unique($flags))]);
        }
    }
}
