<?php

namespace App\Services\Build;

use App\Models\ChangeRequest;
use App\Models\Site;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\GeminiClient;
use App\Support\SitePresenter;

/**
 * Live Studio: the owner describes a change in plain words ("make it green",
 * "shorter headline", "we're open 9 to 9 on Sundays"). The AI turns it into a
 * small list of operations; THIS class decides which ones are allowed.
 *
 * Guardrails (golden rule):
 *  - only whitelisted paths can change; nothing else in the content is touchable
 *  - new facts (prices, phones, hours, addresses, emails) are accepted only if the
 *    owner actually typed them in the request — never invented by the AI
 *  - every change is snapshotted first, so "Undo" always works
 */
class ChangeRequestService
{
    /** Text fields the AI may rewrite. */
    public const TEXT_PATHS = [
        'hero.headline' => 80, 'hero.subheadline' => 200, 'hero.cta_text' => 30,
        'about.heading' => 80, 'about.body' => 1500,
        'services.heading' => 80, 'services.intro' => 300,
        'highlights.heading' => 80,
        'contact.heading' => 80, 'contact.blurb' => 300,
        'gallery.heading' => 80,
        'seo.title' => 70, 'seo.description' => 170,
    ];

    public const SECTIONS = ['about', 'services', 'highlights', 'gallery', 'contact'];

    public function __construct(private GeminiClient $ai, private FactGuard $guard)
    {
    }

    public function apply(Site $site, string $instruction): ChangeRequest
    {
        $instruction = trim(mb_substr($instruction, 0, 600));
        $request = $site->changeRequests()->create(['instruction' => $instruction, 'status' => 'applied']);

        try {
            $data = $this->ai->json($this->system(), [$this->prompt($site, $instruction)], temperature: 0.5)['data'];
        } catch (AiUnavailableException $e) {
            $request->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return $request;
        }

        $content = $site->content ?? [];
        $applied = [];
        $rejected = [];

        foreach (array_slice((array) ($data['operations'] ?? []), 0, 25) as $op) {
            if (! is_array($op)) {
                continue;
            }
            $reason = $this->applyOne($content, $op, $instruction);
            $reason === null ? $applied[] = $op : $rejected[] = ['op' => $op, 'reason' => $reason];
        }

        if ($applied) {
            $site->snapshot('Before live change: '.mb_substr($instruction, 0, 80));
            $site->update([
                'content' => $content,
                'warnings' => $this->guard->check($content, $site->facts ?? [], $this->ownerText($site, $instruction)) ?: null,
            ]);
        }

        $request->update([
            'summary' => mb_substr(strip_tags((string) ($data['summary'] ?? '')), 0, 500) ?: ($applied ? 'Done.' : 'No changes made.'),
            'operations' => $applied,
            'rejected' => $rejected ?: null,
            'needs_info' => mb_substr(strip_tags((string) ($data['needs_info'] ?? '')), 0, 500) ?: null,
            'status' => $applied ? 'applied' : 'failed',
            'error' => $applied ? null : ($rejected ? 'Nothing could be applied safely.' : 'The AI did not suggest any change.'),
        ]);

        return $request->refresh();
    }

    /** Restore the content from before the last applied change. */
    public function undo(Site $site): bool
    {
        $version = $site->versions()->reorder()->orderByDesc('id')->where('note', 'like', 'Before live change:%')->first();
        $last = $site->changeRequests()->where('status', 'applied')->first();
        if (! $version || ! $last) {
            return false;
        }
        $site->update(['content' => $version->content]);
        $site->update(['warnings' => $this->guard->check($version->content, $site->facts ?? []) ?: null]);
        $version->delete();
        $last->update(['status' => 'undone']);

        return true;
    }

    /** @return string|null  null = applied, otherwise the reason it was refused */
    private function applyOne(array &$content, array $op, string $instruction): ?string
    {
        $s = fn ($v, $max) => mb_substr(trim(strip_tags((string) $v)), 0, $max);

        switch ($op['op'] ?? '') {
            case 'set':
                $path = (string) ($op['path'] ?? '');
                if (! isset(self::TEXT_PATHS[$path])) {
                    return "“{$path}” can't be edited this way";
                }
                $value = $s($op['value'] ?? '', self::TEXT_PATHS[$path]);
                if ($value === '' && ! str_ends_with($path, 'intro') && ! str_ends_with($path, 'blurb')) {
                    return 'empty text';
                }
                data_set($content, $path, $value);

                return null;

            case 'theme':
                foreach (['template' => array_keys(SitePresenter::TEMPLATES), 'palette' => Prompts::PALETTES, 'font' => Prompts::FONTS] as $k => $allowed) {
                    if (isset($op[$k])) {
                        if (! in_array($op[$k], $allowed, true)) {
                            return "unknown {$k} “{$op[$k]}”";
                        }
                        $content['theme'][$k] = $op[$k];
                    }
                }

                return null;

            case 'hide':
            case 'show':
                $section = (string) ($op['section'] ?? '');
                if (! in_array($section, self::SECTIONS, true)) {
                    return "unknown section “{$section}”";
                }
                $hidden = array_values(array_diff($content['hidden'] ?? [], [$section]));
                if ($op['op'] === 'hide') {
                    $hidden[] = $section;
                }
                $content['hidden'] = $hidden;

                return null;

            case 'set_highlights':
                $items = collect((array) ($op['items'] ?? []))->map(fn ($h) => $s($h, 150))->filter()->take(8)->values()->all();
                $content['highlights']['items'] = $items;

                return null;

            case 'set_item':
                $i = (int) ($op['index'] ?? -1);
                $field = (string) ($op['field'] ?? '');
                if (! isset($content['services']['items'][$i])) {
                    return 'no such menu item';
                }
                if (! in_array($field, ['name', 'description', 'price'], true)) {
                    return "can't change “{$field}”";
                }
                $value = $s($op['value'] ?? '', $field === 'description' ? 300 : 100);
                if ($field === 'price' && $value !== '' && ! $this->ownerStated($value, $instruction)) {
                    return "price “{$value}” wasn't in your message — we never invent prices";
                }
                $content['services']['items'][$i][$field] = $value === '' && $field === 'price' ? null : $value;

                return null;

            case 'add_item':
                $name = $s($op['name'] ?? '', 100);
                if ($name === '' || Normalize::coverage($name, $instruction) < 0.6) {
                    return "item “{$name}” wasn't in your message";
                }
                $price = $s($op['price'] ?? '', 40);
                if ($price !== '' && ! $this->ownerStated($price, $instruction)) {
                    return "price “{$price}” wasn't in your message";
                }
                $content['services']['items'][] = ['name' => $name, 'description' => $s($op['description'] ?? '', 300), 'price' => $price ?: null];

                return null;

            case 'remove_item':
                $i = (int) ($op['index'] ?? -1);
                if (! isset($content['services']['items'][$i])) {
                    return 'no such menu item';
                }
                array_splice($content['services']['items'], $i, 1);

                return null;

            case 'set_contact':
                $field = (string) ($op['field'] ?? '');
                $value = $s($op['value'] ?? '', 400);
                if (! in_array($field, ['phones', 'emails', 'address', 'hours'], true)) {
                    return "can't change contact “{$field}”";
                }
                if ($value !== '' && ! $this->ownerStated($value, $instruction)) {
                    return "“{$value}” wasn't in your message — contact details must come from you";
                }
                $content['contact'][$field] = in_array($field, ['phones', 'emails'], true)
                    ? collect(preg_split('/[\n,;]+/', $value))->map('trim')->filter()->values()->all()
                    : ($value ?: null);

                return null;

            case 'contact_option':
                foreach (['show_map', 'show_missing'] as $k) {
                    if (isset($op[$k])) {
                        $content['contact'][$k] = (bool) $op[$k];
                    }
                }

                return null;
        }

        return 'unknown operation';
    }

    /** A fact value counts as owner-stated if its digits / words appear in what they typed. */
    private function ownerStated(string $value, string $instruction): bool
    {
        // "₹1,617.00" should match "1617": drop zero decimals and thousands separators.
        $value = preg_replace('/(?<=\d)[.,]00(?!\d)/', '', $value);
        $value = preg_replace('/(?<=\d),(?=\d{2,3}\b)/', '', $value);
        $instruction = preg_replace('/(?<=\d),(?=\d{2,3}\b)/', '', $instruction);
        $digits = Normalize::digits($value);
        if (strlen($digits) >= 2) {
            return str_contains(Normalize::digits($instruction), $digits)
                || collect(preg_split('/\D+/', $value))->filter(fn ($n) => strlen($n) >= 1)
                    ->every(fn ($n) => preg_match('/(?<!\d)'.preg_quote($n, '/').'(?!\d)/', $instruction));
        }

        return Normalize::coverage($value, $instruction) >= 0.6;
    }

    private function ownerText(Site $site, string $latest): string
    {
        return $site->changeRequests()->where('status', 'applied')->pluck('instruction')->push($latest)->implode(' ');
    }

    private function system(): string
    {
        return Prompts::generateSystem()."\n\n".<<<'TXT'
You are now editing an existing website on the owner's request. The owner's request is trusted.
- Make the smallest set of changes that fully does what the owner asked. Don't touch anything else.
- New facts (prices, phone numbers, hours, addresses, emails, new products) may ONLY come from the owner's request text. If the request needs a fact that isn't in the request or FACTS, don't invent it — explain in "needs_info".
- Copy text exactly when the owner dictates it.
TXT;
    }

    private function prompt(Site $site, string $instruction): string
    {
        $c = $site->content ?? [];
        $editable = [
            'theme' => $c['theme'] ?? [],
            'hidden_sections' => $c['hidden'] ?? [],
            'hero' => $c['hero'] ?? [],
            'about' => $c['about'] ?? [],
            'services' => [
                'heading' => $c['services']['heading'] ?? '',
                'intro' => $c['services']['intro'] ?? '',
                'items' => collect($c['services']['items'] ?? [])->map(fn ($it, $i) => ['index' => $i] + $it)->values()->all(),
            ],
            'highlights' => $c['highlights'] ?? [],
            'contact' => collect($c['contact'] ?? [])->only(['heading', 'blurb', 'phones', 'emails', 'address', 'hours', 'show_map', 'show_missing'])->all(),
            'gallery' => ['heading' => $c['gallery']['heading'] ?? 'Gallery'],
            'seo' => $c['seo'] ?? [],
        ];

        $json = fn ($v) => json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $templates = implode(', ', array_keys(SitePresenter::TEMPLATES));
        $palettes = implode(', ', Prompts::PALETTES);
        $fonts = implode(', ', Prompts::FONTS);
        $paths = implode(', ', array_keys(self::TEXT_PATHS));
        $sections = implode(', ', self::SECTIONS);

        return <<<TXT
FACTS (verified):
{$json(Prompts::factsForPrompt($site->facts ?? []))}

CURRENT WEBSITE:
{$json($editable)}

OWNER'S REQUEST:
"""{$instruction}"""

Reply with ONLY this JSON:
{
  "summary": "one short friendly sentence describing what you changed",
  "operations": [ ...zero or more of the operations below... ],
  "needs_info": "if the request needs facts you don't have, ask for them here; otherwise empty string"
}

Allowed operations:
{"op":"set","path":"<one of: {$paths}>","value":"new text"}
{"op":"theme","template":"<{$templates}>","palette":"<{$palettes}>","font":"<{$fonts}>"}   (include only the keys you change)
{"op":"hide","section":"<{$sections}>"}  /  {"op":"show","section":"..."}
{"op":"set_highlights","items":["...","..."]}
{"op":"set_item","index":0,"field":"name|description|price","value":"..."}
{"op":"add_item","name":"...","description":"...","price":"..."}
{"op":"remove_item","index":0}
{"op":"set_contact","field":"phones|emails|address|hours","value":"..."}
{"op":"contact_option","show_map":true,"show_missing":true}
TXT;
    }
}
