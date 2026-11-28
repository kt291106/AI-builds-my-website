<?php

namespace App\Services\Build;

use App\Models\Clarification;
use App\Models\Site;
use Illuminate\Support\Collection;

/**
 * Turns verified raw facts into questions for the owner (conflicts, unconfirmed
 * web-only facts, missing essentials), and then into the final fact sheet once
 * the owner has answered. This is deterministic code, not AI.
 */
class FactResolver
{
    public const OMIT = '__omit__';

    public const ALL = '__all__';

    private const MAX_QUESTIONS = 10;

    /** field => [singular with article, plural] */
    private const LABELS = [
        'phone' => ['a phone number', 'phone numbers'],
        'email' => ['an email address', 'email addresses'],
        'address' => ['an address', 'addresses'],
        'hours' => ['opening hours', 'sets of opening hours'],
        'website' => ['a website', 'websites'],
        'year_founded' => ['a founding year', 'founding years'],
        'owner_name' => ["an owner's name", "owner's names"],
    ];

    /** Fields where several values can all be true (several numbers, several outlets). */
    private const MULTI_OK = ['phone', 'email', 'address', 'hours'];

    /** Facts that must be right on a business website, so web-only values need a "yes". */
    private const CONFIRM_IF_WEB_ONLY = ['phone', 'email', 'address', 'hours'];

    public function buildQuestions(Site $site): int
    {
        $raw = $site->raw_facts ?? [];
        $labels = $site->sources()->pluck('label', 'id');
        $types = $site->sources()->pluck('type', 'id');
        $questions = [];

        foreach (FactExtractor::SINGLE as $field) {
            $values = collect($raw['single'][$field] ?? []);
            [$one, $many] = self::LABELS[$field];
            $label = preg_replace('/^(a|an) /', '', $one);

            if ($values->count() > 1) {
                $options = $values->map(fn ($v) => ['value' => $v['value'], 'label' => $v['value'].$this->from($v['source_ids'], $labels)]);
                if (in_array($field, self::MULTI_OK, true)) {
                    $options->push(['value' => self::ALL, 'label' => 'All of these are correct — show them all']);
                }
                $options->push(['value' => self::OMIT, 'label' => "Don't show {$one}"]);
                $questions[] = ['kind' => 'conflict', 'field' => $field,
                    'question' => "Your sources list {$values->count()} different {$many}. Which is right?",
                    'options' => $options->values()->all()];
            } elseif ($values->count() === 1 && in_array($field, self::CONFIRM_IF_WEB_ONLY, true)
                && $this->onlyFromWeb($values[0]['source_ids'], $types)) {
                $questions[] = ['kind' => 'confirm', 'field' => $field,
                    'question' => "We found this {$label} on the web, not in what you gave us: \"{$values[0]['value']}\". Is it correct?",
                    'options' => [
                        ['value' => $values[0]['value'], 'label' => 'Yes, use it'],
                        ['value' => self::OMIT, 'label' => 'No / leave it out'],
                    ]];
            }
        }

        foreach ($raw['services'] ?? [] as $svc) {
            if (count($svc['prices'] ?? []) > 1) {
                $options = collect($svc['prices'])->map(fn ($p) => ['value' => $p['value'], 'label' => $p['value'].$this->from($p['source_ids'], $labels)]);
                $options->push(['value' => self::OMIT, 'label' => "Don't show a price"]);
                $questions[] = ['kind' => 'conflict', 'field' => 'price:'.Normalize::text($svc['name']),
                    'question' => "Two different prices for \"{$svc['name']}\". Which is current?",
                    'options' => $options->values()->all()];
            }
        }

        if (empty($raw['single']['phone']) && empty($raw['single']['email'])) {
            $questions[] = ['kind' => 'missing', 'field' => 'phone',
                'question' => "We couldn't find a phone number. What number should customers call? (Leave blank to skip.)",
                'options' => []];
        }
        if (empty($raw['single']['address'])) {
            $questions[] = ['kind' => 'missing', 'field' => 'address',
                'question' => "We couldn't find your address. Where can customers find you? (Leave blank if you don't have a shop or office.)",
                'options' => []];
        }
        if (empty($raw['services']) && empty($raw['summary'])) {
            $questions[] = ['kind' => 'missing', 'field' => 'services',
                'question' => 'What do you sell or offer? List your main products or services, one per line. (Leave blank to skip.)',
                'options' => []];
        }

        foreach (array_slice($questions, 0, self::MAX_QUESTIONS) as $q) {
            $site->clarifications()->create($q);
        }

        return min(count($questions), self::MAX_QUESTIONS);
    }

    public function resolve(Site $site): array
    {
        $raw = $site->raw_facts ?? [];
        /** @var Collection<string, Clarification> $answers */
        $answers = $site->clarifications()->whereIn('kind', ['conflict', 'confirm', 'missing'])->get()->keyBy('field');

        $facts = [
            'name' => $site->business_name,
            'city' => $site->city,
            'category' => $raw['category'] ?? $site->category,
            'summary' => $raw['summary']['value'] ?? null,
        ];

        foreach (FactExtractor::SINGLE as $field) {
            $values = collect($raw['single'][$field] ?? [])->pluck('value');
            $q = $answers->get($field);
            $multi = in_array($field, ['phone', 'email'], true);

            if ($q) {
                $answer = trim((string) $q->answer);
                $chosen = match (true) {
                    $q->status === 'skipped', $answer === '', $answer === self::OMIT => [],
                    $answer === self::ALL => $values->all(),
                    default => [$answer],
                };
            } else {
                $chosen = $values->count() === 1 ? [$values[0]] : [];
            }

            // Single-value fields (address, hours) keep every chosen value, one per line.
            $facts[$field] = $multi ? array_values($chosen) : (implode("\n", $chosen) ?: null);
        }

        $facts['services'] = collect($raw['services'] ?? [])->map(function ($svc) use ($answers) {
            $q = $answers->get('price:'.Normalize::text($svc['name']));
            $prices = collect($svc['prices'] ?? [])->pluck('value');
            $price = $q
                ? (in_array(trim((string) $q->answer), ['', self::OMIT], true) || $q->status === 'skipped' ? null : trim($q->answer))
                : ($prices->count() === 1 ? $prices[0] : null);

            return ['name' => $svc['name'], 'description' => $svc['description'] ?? '', 'price' => $price];
        })->values()->all();

        $servicesAnswer = $answers->get('services');
        if ($servicesAnswer && filled($servicesAnswer->answer)) {
            foreach (preg_split('/\r?\n/', $servicesAnswer->answer) as $line) {
                if (trim($line) !== '') {
                    $facts['services'][] = ['name' => trim($line), 'description' => '', 'price' => null];
                }
            }
        }

        $facts['highlights'] = collect($raw['highlights'] ?? [])->pluck('value')->values()->all();

        // Social links come only from links the owner gave us — never from scraped pages.
        $facts['social'] = $site->sources()->whereIn('type', ['social', 'google'])->whereNotNull('url')->get()
            ->map(fn ($s) => ['platform' => $s->platform ?: 'link', 'url' => $s->url])
            ->unique('url')->values()->all();
        if (! $facts['website']) {
            $facts['website'] = $site->sources()->where('type', 'link')->whereNull('platform')->value('url');
        }

        $site->update(['facts' => $facts]);

        return $facts;
    }

    private function onlyFromWeb(array $ids, Collection $types): bool
    {
        return collect($ids)->every(fn ($id) => ($types[$id] ?? null) === 'search');
    }

    private function from(array $ids, Collection $labels): string
    {
        $names = collect($ids)->map(fn ($id) => $labels[$id] ?? null)->filter()->unique()->take(3);

        return $names->isEmpty() ? '' : '  (from: '.$names->implode(', ').')';
    }
}
