<?php

namespace App\Services\Build;

use App\Models\Site;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\GeminiClient;
use App\Services\Ingest\InjectionScanner;

/**
 * Searches the web (Gemini + Google Search grounding) for the business and stores
 * each distinct match as a "search" source. If more than one business could be the
 * owner's, or we can't tie the single match to the owner's own inputs, we ask.
 */
class WebSearcher
{
    public function __construct(private GeminiClient $ai, private InjectionScanner $scanner)
    {
    }

    public function run(Site $site): void
    {
        if (! config('services.gemini.search')) {
            return;
        }

        $hints = $site->sources()->whereNotNull('url')->pluck('url')->all();
        try {
            $result = $this->ai->json(
                'You are a careful research assistant. You only report what search results say.',
                [Prompts::search($site->business_name, $site->city, $hints)],
                search: true,
            );
        } catch (AiUnavailableException $e) {
            // Web research is optional: carry on with the owner's own inputs, and say so.
            // We deliberately do NOT fall back to the model's memory — that would be guessing.
            $site->sources()->create([
                'type' => 'search',
                'label' => 'Web research',
                'status' => 'failed',
                'error' => (str_contains($e->getMessage(), 'quota')
                    ? 'Web search is not available on this AI key right now (quota used up).'
                    : 'Web search is unavailable right now.')
                    .' We used only what you gave us — add links, files or notes for a fuller site.',
            ]);

            return;
        }

        $candidates = collect($result['data']['candidates'] ?? [])
            ->filter(fn ($c) => is_array($c) && filled($c['name'] ?? null))
            ->take(4)->values();

        if ($candidates->isEmpty()) {
            return;
        }

        $created = $candidates->map(function (array $c, int $i) use ($site, $result) {
            $text = collect([
                'Name: '.$c['name'],
                ! empty($c['address']) ? 'Address: '.$c['address'] : null,
                ! empty($c['phone']) ? 'Phone: '.$c['phone'] : null,
                ! empty($c['website']) ? 'Website: '.$c['website'] : null,
                ! empty($c['category']) ? 'Category: '.$c['category'] : null,
                ! empty($c['hours']) ? 'Hours: '.$c['hours'] : null,
                ! empty($c['summary']) ? 'Summary: '.$c['summary'] : null,
                ...collect($c['facts'] ?? [])->filter(fn ($f) => is_string($f))->map(fn ($f) => '- '.$f)->all(),
            ])->filter()->implode("\n");

            $flags = $this->scanner->scan($text);

            return $site->sources()->create([
                'type' => 'search',
                'label' => 'Web search: '.$c['name'].(! empty($c['address']) ? ' — '.$c['address'] : ''),
                'status' => 'ok',
                'extracted_text' => $flags ? $this->scanner->redact($text) : $text,
                'injection_flags' => $flags ?: null,
                'meta' => ['candidate' => $c, 'index' => $i, 'web_sources' => array_slice($result['grounding'], 0, 8)],
            ]);
        });

        $matched = $created->filter(fn ($s) => $this->matchesOwnerInputs($site, $s->meta['candidate']));

        if ($matched->count() === 1) {
            // Phone or website matches what the owner gave us: no need to ask.
            $created->reject(fn ($s) => $s->is($matched->first()))->each->update(['status' => 'excluded', 'error' => 'A different business with a similar name.']);

            return;
        }

        $options = $created->map(fn ($s) => [
            'value' => (string) $s->id,
            'label' => collect([$s->meta['candidate']['name'], $s->meta['candidate']['address'] ?? null, $s->meta['candidate']['phone'] ?? null])->filter()->implode(' · '),
        ])->push(['value' => '__none__', 'label' => 'None of these — only use what I provided'])->values()->all();

        $site->clarifications()->create([
            'kind' => 'business_match',
            'field' => 'business',
            'question' => $created->count() > 1
                ? "We found {$created->count()} businesses called \"{$site->business_name}\" online. Which one is yours?"
                : 'We found this business online. Is it yours?',
            'options' => $options,
        ]);
    }

    public function applyAnswer(Site $site, string $answer): void
    {
        $site->sources()->where('type', 'search')->get()->each(function ($s) use ($answer) {
            if ((string) $s->id !== $answer) {
                $s->update(['status' => 'excluded', 'error' => 'Not your business (you told us).']);
            }
        });
    }

    private function matchesOwnerInputs(Site $site, array $candidate): bool
    {
        $owner = $site->sources()->whereIn('type', ['file', 'link', 'social', 'google', 'notes'])->get();
        $ownerText = $owner->pluck('extracted_text')->implode(' ').' '.$owner->pluck('url')->implode(' ');

        if (! empty($candidate['phone'])) {
            $p = Normalize::phone($candidate['phone']);
            if (strlen($p) >= 8 && str_contains(Normalize::digits($ownerText), $p)) {
                return true;
            }
        }
        if (! empty($candidate['website'])) {
            $host = Normalize::key('website', $candidate['website']);
            $host = explode('/', $host)[0];
            if ($host && str_contains(mb_strtolower($ownerText), $host)) {
                return true;
            }
        }

        return false;
    }
}
