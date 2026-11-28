<?php

namespace App\Support;

use App\Models\Site;
use App\Services\Build\Normalize;

/**
 * Explains where each fact on the website came from:
 * "You typed it", "Your document", "Your photo", "Your link", "Web research" or "You confirmed".
 */
class FactProvenance
{
    public const KINDS = [
        'input' => ['Your input', 'bg-ink text-ivory'],
        'document' => ['Document', 'bg-[#E7EFE7] text-[#2F4A32]'],
        'photo' => ['Photo', 'bg-[#EDEAE4] text-ink-2'],
        'link' => ['Your link', 'bg-[#EDEAE4] text-ink-2'],
        'web' => ['Web research', 'bg-[#E6E9EF] text-[#2C3A55]'],
        'confirmed' => ['You confirmed', 'bg-gold-soft text-gold-dark'],
    ];

    /**
     * @return array<string, array<int, array{value: string, kinds: string[], sources: string[]}>>
     */
    public static function for(Site $site): array
    {
        $facts = $site->facts ?? [];
        $raw = $site->raw_facts ?? [];
        $sources = $site->sources->keyBy('id');
        $answered = $site->clarifications->where('status', 'answered')->keyBy('field');

        $describe = function (string $field, string $value, array $rawValues) use ($sources, $answered) {
            $kinds = [];
            $names = [];
            foreach ($rawValues as $rv) {
                if (! Normalize::same($field === 'price' ? 'text' : $field, (string) $rv['value'], $value)) {
                    continue;
                }
                foreach ($rv['source_ids'] ?? [] as $id) {
                    $s = $sources[$id] ?? null;
                    if (! $s) {
                        continue;
                    }
                    $kinds[] = match (true) {
                        $s->type === 'notes' => 'input',
                        $s->type === 'search' => 'web',
                        $s->isImage() => 'photo',
                        $s->type === 'file' => 'document',
                        default => 'link',
                    };
                    $names[] = $s->type === 'search' ? 'web search' : $s->displayName();
                }
            }
            if ($answered->has($field)) {
                $kinds[] = 'confirmed';
            }
            if (! $kinds) {
                $kinds[] = 'input'; // typed by the owner in a question or the editor
            }

            return ['value' => $value, 'kinds' => array_values(array_unique($kinds)), 'sources' => array_values(array_unique($names))];
        };

        $out = [];
        foreach (['phone', 'email', 'address', 'hours', 'website', 'year_founded', 'owner_name'] as $field) {
            $values = (array) ($facts[$field] ?? []);
            foreach (array_filter($values) as $v) {
                $out[$field][] = $describe($field, (string) $v, $raw['single'][$field] ?? []);
            }
        }

        foreach ($facts['services'] ?? [] as $svc) {
            $rawSvc = collect($raw['services'] ?? [])->first(fn ($r) => Normalize::text($r['name']) === Normalize::text($svc['name']));
            $label = $svc['name'].(! empty($svc['price']) ? ' — '.$svc['price'] : '');
            $out['services'][] = $describe('text', $label, $rawSvc ? [['value' => $label, 'source_ids' => $rawSvc['source_ids']]] : []);
        }

        foreach ($facts['highlights'] ?? [] as $h) {
            $out['highlights'][] = $describe('text', $h, $raw['highlights'] ?? []);
        }

        return $out;
    }
}
