<?php

namespace App\Services\Ingest;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Fetches a public web page and extracts what's useful: title, meta description,
 * schema.org JSON-LD, tel:/mailto: links and visible text.
 *
 * Social networks (Instagram, Facebook, LinkedIn...) usually return a login wall to
 * bots. We detect that and report the source as "blocked" rather than pretending we
 * read it. We never try to evade the block.
 */
class LinkFetcher
{
    public const MAX_CHARS = 15000;

    private const PLATFORMS = [
        'instagram.com' => 'instagram',
        'facebook.com' => 'facebook',
        'fb.com' => 'facebook',
        'linkedin.com' => 'linkedin',
        'twitter.com' => 'x',
        'x.com' => 'x',
        'youtube.com' => 'youtube',
        'youtu.be' => 'youtube',
        'wa.me' => 'whatsapp',
        'whatsapp.com' => 'whatsapp',
        'tiktok.com' => 'tiktok',
        'pinterest.com' => 'pinterest',
        'zomato.com' => 'zomato',
        'swiggy.com' => 'swiggy',
        'justdial.com' => 'justdial',
        'g.page' => 'google',
        'maps.app.goo.gl' => 'google',
        'goo.gl' => 'google',
    ];

    public static function platformFor(string $url): ?string
    {
        $host = strtolower(preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)));
        foreach (self::PLATFORMS as $domain => $platform) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return $platform;
            }
        }
        if (str_contains($host, 'google.') && (str_contains($url, '/maps') || str_contains($url, 'business'))) {
            return 'google';
        }

        return null;
    }

    /**
     * @return array{status: string, text: ?string, meta: array, error: ?string}
     */
    public function fetch(string $url): array
    {
        if (! $this->isSafePublicUrl($url)) {
            return $this->result('failed', error: 'Only public http(s) links can be read.');
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; AIBuildsMyWebsite/1.0; +https://websites.co.in)',
                'Accept' => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'en-IN,en;q=0.8',
            ])->timeout(12)->withOptions(['allow_redirects' => ['max' => 5, 'track_redirects' => true]])->get($url);
        } catch (Throwable $e) {
            return $this->result('failed', error: 'Could not reach this link.');
        }

        $platform = self::platformFor($url);
        $finalUrl = last($response->header('X-Guzzle-Redirect-History') ? explode(', ', $response->header('X-Guzzle-Redirect-History')) : [$url]);

        if (in_array($response->status(), [401, 403, 429, 999], true)) {
            return $this->result('blocked', meta: ['platform' => $platform], error: $this->blockedMessage($platform, $response->status()));
        }
        if (! $response->successful()) {
            return $this->result('failed', error: "The page returned HTTP {$response->status()}.");
        }

        $type = (string) $response->header('Content-Type');
        if ($type && ! str_contains($type, 'html') && ! str_contains($type, 'text')) {
            return $this->result('failed', error: 'Link is not a web page.');
        }

        $parsed = $this->parseHtml($response->body());

        $loginWall = preg_match('#/(login|accounts/login|checkpoint|authwall|signup)#i', (string) $finalUrl)
            || ($platform && in_array($platform, ['instagram', 'facebook', 'linkedin', 'x', 'tiktok'], true)
                && mb_strlen($parsed['text']) < 400 && ! $parsed['description']);

        if ($loginWall || ($platform === 'google' && mb_strlen($parsed['text']) < 200)) {
            // Keep any public preview metadata (og:description) — it is real, published text.
            $preview = trim(($parsed['title'] ?? '')."\n".($parsed['description'] ?? ''));

            return $this->result(
                $preview !== '' && mb_strlen($preview) > 30 ? 'ok' : 'blocked',
                text: $preview ?: null,
                meta: ['platform' => $platform, 'partial' => true, 'title' => $parsed['title']],
                error: $this->blockedMessage($platform, $response->status()),
            );
        }

        $text = collect([
            $parsed['title'] ? 'Page title: '.$parsed['title'] : null,
            $parsed['description'] ? 'Description: '.$parsed['description'] : null,
            $parsed['jsonld'] ? "Structured data (schema.org):\n".$parsed['jsonld'] : null,
            $parsed['links'] ? "Contact links: ".implode(', ', $parsed['links']) : null,
            "Page text:\n".$parsed['text'],
        ])->filter()->implode("\n\n");

        return $this->result('ok', text: mb_substr($text, 0, self::MAX_CHARS), meta: [
            'platform' => $platform,
            'title' => $parsed['title'],
            'hidden_text' => $parsed['hidden'],
        ]);
    }

    private function parseHtml(string $html): array
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR);
        libxml_clear_errors();
        $xp = new DOMXPath($dom);

        $meta = fn (string $q) => ($n = $xp->query($q)->item(0)) ? trim($n->getAttribute('content')) : null;
        $title = trim((string) ($xp->query('//title')->item(0)?->textContent)) ?: $meta('//meta[@property="og:title"]');
        $description = $meta('//meta[@name="description"]') ?: $meta('//meta[@property="og:description"]');

        $jsonld = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') as $node) {
            $jsonld[] = mb_substr(trim($node->textContent), 0, 4000);
        }

        $links = [];
        foreach ($xp->query('//a[starts-with(@href,"tel:") or starts-with(@href,"mailto:")]') as $a) {
            $links[] = trim($a->getAttribute('href'));
        }

        // Text hidden from humans is a classic place to smuggle instructions to AIs.
        $hidden = [];
        foreach ($xp->query('//*[contains(translate(@style," ",""),"display:none") or contains(translate(@style," ",""),"font-size:0") or @hidden]') as $node) {
            $t = trim(preg_replace('/\s+/', ' ', $node->textContent));
            if ($t !== '') {
                $hidden[] = mb_substr($t, 0, 300);
            }
            $node->parentNode?->removeChild($node);
        }
        foreach ($xp->query('//comment()') as $c) {
            $c->parentNode?->removeChild($c);
        }
        foreach (['script', 'style', 'noscript', 'svg', 'iframe', 'template'] as $tag) {
            foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        $text = $body ? $body->textContent : '';
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode($text)));

        return [
            'title' => $title ? mb_substr($title, 0, 200) : null,
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'jsonld' => implode("\n", $jsonld),
            'links' => array_values(array_unique($links)),
            'text' => mb_substr($text, 0, 10000),
            'hidden' => array_slice($hidden, 0, 10),
        ];
    }

    /** Basic SSRF protection: refuse localhost/private networks. */
    public function isSafePublicUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }
        $host = $parts['host'];
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    private function blockedMessage(?string $platform, int $status): string
    {
        $name = $platform ? ucfirst($platform) : 'This site';

        return "{$name} doesn't allow automated reading (HTTP {$status} / login wall). "
            .'We kept the link for your website, but used none of its content. '
            .'Paste anything important from it into the notes box.';
    }

    private function result(string $status, ?string $text = null, array $meta = [], ?string $error = null): array
    {
        return compact('status', 'text', 'meta', 'error');
    }
}
