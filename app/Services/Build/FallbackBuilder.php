<?php

namespace App\Services\Build;

use App\Models\Site;

/**
 * Builds a plain but correct site without any AI, for when the AI is down.
 * Uses only the owner's own inputs; anything ambiguous is left out and flagged.
 */
class FallbackBuilder
{
    public function __construct(private SiteGenerator $generator)
    {
    }

    public function build(Site $site): void
    {
        $owner = $site->sources()->usable()->whereIn('type', ['notes', 'file', 'link', 'google', 'social'])->get();
        $text = $owner->pluck('extracted_text')->filter()->implode("\n");
        $warnings = [];

        // Prefer the already-resolved fact sheet if the AI got that far.
        $facts = $site->facts ?: [];
        $phones = $facts['phone'] ?? Normalize::findPhones($text);
        $emails = $facts['email'] ?? Normalize::findEmails($text);
        if (! isset($facts['phone']) && count($phones) > 1) {
            $warnings['contact'][] = 'We found '.count($phones).' different phone numbers and left them out. Add the right one below.';
            $phones = [];
        }
        if (! isset($facts['email']) && count($emails) > 1) {
            $warnings['contact'][] = 'We found several email addresses and left them out. Add the right one below.';
            $emails = [];
        }

        $facts += [
            'name' => $site->business_name, 'city' => $site->city, 'phone' => $phones, 'email' => $emails,
            'services' => [], 'highlights' => [],
            'social' => $site->sources()->whereIn('type', ['social', 'google'])->get()
                ->map(fn ($s) => ['platform' => $s->platform ?: 'link', 'url' => $s->url])->values()->all(),
        ];
        $site->update(['facts' => $facts]);

        // The city is already shown above the headline by the template.
        $subheadline = filled($facts['category'] ?? null) ? ucfirst($facts['category']) : '';
        $content = $this->generator->assemble($site, [
            'hero' => ['headline' => $site->business_name, 'subheadline' => $subheadline, 'cta_text' => 'Contact us'],
            'about' => ['heading' => 'About us', 'body' => $facts['summary'] ?? (string) $site->notes],
            'services' => ['heading' => 'What we offer', 'intro' => '', 'items' => []],
            'highlights' => ['heading' => 'Highlights', 'items' => $facts['highlights']],
            'contact' => ['heading' => 'Get in touch', 'blurb' => ''],
            'seo' => ['title' => $site->business_name.($site->city ? ' — '.$site->city : ''), 'description' => ''],
        ], $facts);

        $site->update([
            'content' => $content,
            'warnings' => $warnings + ['about' => ['Built without AI. Review and edit the text before publishing.']],
            'status' => 'generated',
            'built_without_ai' => true,
            'last_error' => null,
        ]);
        $site->snapshot('Built without AI');
    }
}
