<?php

namespace App\Services\Build;

use App\Models\Site;
use App\Services\Ai\GeminiClient;
use App\Support\SitePresenter;
use InvalidArgumentException;

/**
 * Writes the website from the resolved fact sheet. The AI only sees verified facts
 * (never raw files or pages), and only writes prose. Names, prices, phone numbers,
 * addresses, photos and links are filled in by code straight from the facts.
 */
class SiteGenerator
{
    public const SECTIONS = ['hero', 'about', 'services', 'highlights', 'gallery', 'contact'];

    public const REGENERATABLE = ['hero', 'about', 'services', 'highlights', 'contact', 'seo'];

    public function __construct(private GeminiClient $ai, private FactGuard $guard)
    {
    }

    public function generate(Site $site): array
    {
        $facts = $site->facts ?? [];
        $data = $this->ai->json(Prompts::generateSystem(), [Prompts::generateRequest($facts)], temperature: 0.6)['data'];

        $content = $this->assemble($site, $data, $facts);
        $this->save($site, $content, 'Generated with AI');

        return $content;
    }

    public function regenerateSection(Site $site, string $section, ?string $instruction): array
    {
        if (! in_array($section, self::REGENERATABLE, true)) {
            throw new InvalidArgumentException('This section cannot be regenerated.');
        }

        $facts = $site->facts ?? [];
        $content = $site->content ?? [];
        $current = $this->aiView($section, $content[$section] ?? [], $facts);

        $data = $this->ai->json(
            Prompts::generateSystem(),
            [Prompts::regenerateRequest($facts, $section, $current, $instruction ? mb_substr($instruction, 0, 300) : null)],
            temperature: 0.9,
        )['data'];

        $site->snapshot("Before regenerating {$section}");
        $fresh = $this->assemble($site, [$section => $data[$section] ?? $data], $facts, $content);
        $content[$section] = $fresh[$section];
        $this->save($site, $content, null);

        return $content;
    }

    /** What the model is allowed to rewrite for a section (no code-owned fields). */
    private function aiView(string $section, array $current, array $facts): array
    {
        if ($section === 'services') {
            return [
                'heading' => $current['heading'] ?? '',
                'intro' => $current['intro'] ?? '',
                'items' => collect($facts['services'] ?? [])->map(fn ($s, $i) => [
                    'ref' => $i,
                    'description' => collect($current['items'] ?? [])->firstWhere('name', $s['name'])['description'] ?? '',
                ])->values()->all(),
            ];
        }
        if ($section === 'contact') {
            return ['heading' => $current['heading'] ?? '', 'blurb' => $current['blurb'] ?? ''];
        }

        return $current;
    }

    /** Merge AI prose with code-owned facts into the stored content structure. */
    public function assemble(Site $site, array $ai, array $facts, array $base = []): array
    {
        $str = fn ($v, $max = 400) => is_string($v) ? mb_substr(trim(strip_tags($v)), 0, $max) : '';

        $theme = $ai['theme'] ?? ($base['theme'] ?? []);
        $content = $base + [
            'theme' => [
                'template' => SitePresenter::templateFor($facts['category'] ?? $site->category),
                'palette' => in_array($theme['palette'] ?? null, Prompts::PALETTES, true) ? $theme['palette'] : 'ocean',
                'font' => in_array($theme['font'] ?? null, Prompts::FONTS, true) ? $theme['font'] : 'modern',
            ],
            'hidden' => [],
        ];

        if (isset($ai['hero'])) {
            $content['hero'] = [
                'headline' => $str($ai['hero']['headline'] ?? '', 80) ?: $site->business_name,
                'subheadline' => $str($ai['hero']['subheadline'] ?? '', 200),
                'cta_text' => $str($ai['hero']['cta_text'] ?? '', 30) ?: 'Contact us',
            ];
        }
        if (isset($ai['about'])) {
            $content['about'] = ['heading' => $str($ai['about']['heading'] ?? '', 80) ?: 'About us', 'body' => $str($ai['about']['body'] ?? '', 1200)];
        }
        if (isset($ai['services'])) {
            $descs = collect($ai['services']['items'] ?? [])->filter(fn ($i) => is_array($i))->keyBy(fn ($i) => (int) ($i['ref'] ?? -1));
            $content['services'] = [
                'heading' => $str($ai['services']['heading'] ?? '', 80) ?: 'What we offer',
                'intro' => $str($ai['services']['intro'] ?? '', 300),
                'items' => collect($facts['services'] ?? [])->map(fn ($s, $i) => [
                    'name' => $s['name'],
                    'description' => $this->usefulDescription(
                        $str($descs[$i]['description'] ?? '', 300) ?: ($s['description'] ?? ''), $s['name'], (string) $s['price']),
                    'price' => $s['price'],
                ])->values()->all(),
            ];
        }
        if (isset($ai['highlights'])) {
            $items = collect($ai['highlights']['items'] ?? [])->map(fn ($h) => $str($h, 150))->filter()->values()->all();
            $content['highlights'] = [
                'heading' => $str($ai['highlights']['heading'] ?? '', 80) ?: 'Why choose us',
                'items' => array_slice($items, 0, count($facts['highlights'] ?? [])),
            ];
        }
        if (isset($ai['contact'])) {
            $content['contact'] = [
                'heading' => $str($ai['contact']['heading'] ?? '', 80) ?: 'Get in touch',
                'blurb' => $str($ai['contact']['blurb'] ?? '', 300),
                'phones' => $base['contact']['phones'] ?? $facts['phone'] ?? [],
                'emails' => $base['contact']['emails'] ?? $facts['email'] ?? [],
                'address' => $base['contact']['address'] ?? $facts['address'] ?? null,
                'hours' => $base['contact']['hours'] ?? $facts['hours'] ?? null,
                'show_map' => $base['contact']['show_map'] ?? filled($facts['address'] ?? null),
                'show_missing' => $base['contact']['show_missing'] ?? true,
            ];
        }
        if (isset($ai['seo'])) {
            $content['seo'] = ['title' => $str($ai['seo']['title'] ?? '', 70), 'description' => $str($ai['seo']['description'] ?? '', 170)];
        }

        $content['gallery'] ??= [
            'heading' => 'Gallery',
            'images' => $site->images()->pluck('id')->all(),
            'hero' => null, // null = first photo, 0 = no banner photo
        ];
        $content['social'] ??= $facts['social'] ?? [];
        $content['website'] ??= $facts['website'] ?? null;

        return $content;
    }

    /** Drop filler like "Moong Halwa priced at ₹525" that only repeats the name and price. */
    private function usefulDescription(string $desc, string $name, string $price): string
    {
        if ($desc === '') {
            return '';
        }
        $filler = ['priced', 'price', 'at', 'for', 'available', 'is', 'our', 'the', 'a', 'an', 'only', 'gst', 'rs', 'inr', 'just', 'and', 'with'];
        $words = collect(explode(' ', Normalize::text($desc)))->filter()
            ->reject(fn ($w) => in_array($w, $filler, true) || is_numeric($w));
        $known = ' '.Normalize::text($name.' '.$price).' ';
        $new = $words->reject(fn ($w) => str_contains($known, ' '.$w.' '));

        return $new->count() <= 1 ? '' : $desc;
    }

    public function save(Site $site, array $content, ?string $note): void
    {
        $site->update([
            'content' => $content,
            'warnings' => $this->guard->check($content, $site->facts ?? []),
        ]);
        if ($note) {
            $site->snapshot($note);
        }
    }
}
