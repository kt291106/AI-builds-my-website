<?php

namespace App\Support;

use App\Models\Site;

/**
 * Prepares everything the public templates need, so the three templates only
 * contain layout. All values come from the saved content (never from raw sources).
 */
class SitePresenter
{
    public const TEMPLATES = [
        'classic' => 'Classic — clean and trustworthy (services, clinics, offices)',
        'bold' => 'Bold — big photos and strong type (shops, salons, fitness)',
        'menu' => 'Menu — warm, menu-style price list (bakeries, restaurants, cafés)',
    ];

    public const PALETTES = [
        'ocean' => ['#1F3A5F', '#0F1E33', '#E6EAF0', '#FAF9F6'],   // navy
        'forest' => ['#2F5D46', '#16291F', '#E4ECE6', '#F8F7F3'],  // bottle green
        'sunset' => ['#A0522D', '#4A2414', '#F3E6DC', '#FBF8F4'],  // terracotta
        'berry' => ['#7A2338', '#3A0F1A', '#F2E3E6', '#FBF8F7'],   // claret
        'slate' => ['#1C1C1C', '#0B0B0B', '#ECE8E1', '#F7F5F0'],   // noir
        'gold' => ['#A8834A', '#2B2419', '#F2EADC', '#FAF7F1'],    // champagne
    ];

    private const FONTS = [
        'modern' => ['Inter:wght@400;500;600;700', "'Inter'", "'Inter'"],
        'serif' => ['Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600', "'Fraunces'", "'Inter'"],
        'friendly' => ['Manrope:wght@400;500;600;700;800', "'Manrope'", "'Manrope'"],
    ];

    private const SOCIAL_NAMES = [
        'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube',
        'whatsapp' => 'WhatsApp', 'google' => 'Google Maps', 'zomato' => 'Zomato', 'swiggy' => 'Swiggy',
        'justdial' => 'Justdial', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest',
    ];

    /** Pick a template from the business category (owner can change it in the editor). */
    public static function templateFor(?string $category): string
    {
        $c = mb_strtolower((string) $category);
        if (preg_match('/bak|cake|caf|coffee|restaur|food|sweet|mithai|dhaba|kitchen|bistro|tea|juice|pizza|biryani|catering|dessert|ice cream/', $c)) {
            return 'menu';
        }
        if (preg_match('/salon|spa|gym|fitness|yoga|boutique|fashion|cloth|shop|store|retail|studio|photo|tattoo|jewel|beauty/', $c)) {
            return 'bold';
        }

        return 'classic';
    }

    public static function data(Site $site, bool $preview): array
    {
        $c = $site->content ?? [];
        [$primary, $dark, $soft, $bg] = self::PALETTES[$c['theme']['palette'] ?? 'ocean'] ?? self::PALETTES['ocean'];
        [$fontUrl, $headFont, $bodyFont] = self::FONTS[$c['theme']['font'] ?? 'modern'] ?? self::FONTS['modern'];

        $gallery = collect($c['gallery']['images'] ?? [])->values();
        $heroChoice = $c['gallery']['hero'] ?? null;
        $heroImg = match (true) {
            $heroChoice === 0 || $heroChoice === '0' => null,       // owner chose "no banner photo"
            $heroChoice !== null && $site->images()->whereKey($heroChoice)->exists() => (int) $heroChoice,
            default => $gallery->first(),
        };

        $contact = $c['contact'] ?? [];
        $hidden = $c['hidden'] ?? [];

        return [
            'site' => $site,
            'c' => $c,
            'preview' => $preview,
            'template' => array_key_exists($c['theme']['template'] ?? '', self::TEMPLATES) ? $c['theme']['template'] : 'classic',
            'colors' => compact('primary', 'dark', 'soft', 'bg'),
            'fontUrl' => $fontUrl, 'headFont' => $headFont, 'bodyFont' => $bodyFont,
            'show' => fn (string $s) => ! in_array($s, $hidden, true),
            'imgUrl' => fn ($id) => route('media', $id).($preview ? '?t='.$site->edit_token : ''),
            'tel' => fn (string $p) => 'tel:'.preg_replace('/[^\d+]/', '', $p),
            'gallery' => $gallery,
            'heroImg' => $heroImg,
            'contact' => $contact,
            'phones' => $contact['phones'] ?? [],
            'emails' => $contact['emails'] ?? [],
            // Golden rule: say a detail is missing instead of inventing it.
            'showMissing' => $contact['show_missing'] ?? true,
            'services' => $c['services']['items'] ?? [],
            'highlights' => $c['highlights']['items'] ?? [],
            'social' => collect($c['social'] ?? [])->filter(fn ($s) => preg_match('#^https?://#i', $s['url'] ?? ''))
                ->map(fn ($s) => $s + ['name' => self::SOCIAL_NAMES[$s['platform']] ?? 'Link'])->values(),
            'website' => preg_match('#^https?://#i', (string) ($c['website'] ?? '')) ? $c['website'] : null,
            'title' => ($c['seo']['title'] ?? '') ?: $site->business_name,
            'aboutHeading' => ($c['about']['heading'] ?? '') ?: 'About us',
            'servicesHeading' => ($c['services']['heading'] ?? '') ?: 'What we offer',
            'contactHeading' => ($contact['heading'] ?? '') ?: 'Get in touch',
            'cta' => ($c['hero']['cta_text'] ?? '') ?: 'Contact us',
        ];
    }
}
