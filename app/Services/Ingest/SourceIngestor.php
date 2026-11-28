<?php

namespace App\Services\Ingest;

use App\Models\Site;
use App\Models\Source;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Creates Source rows from the owner's inputs and reads each one.
 * No AI is used here, so this step works even when the AI is down.
 */
class SourceIngestor
{
    public function __construct(
        private FileExtractor $files,
        private LinkFetcher $links,
        private InjectionScanner $scanner,
    ) {
    }

    /**
     * @param  string[]  $urls
     * @param  UploadedFile[]  $uploads
     */
    public function addInputs(Site $site, array $urls, ?string $googleUrl, array $uploads): void
    {
        if (filled($site->notes)) {
            $site->sources()->create([
                'type' => 'notes', 'label' => 'Your notes', 'status' => 'pending',
                'extracted_text' => mb_substr($site->notes, 0, 10000),
            ]);
        }

        if ($googleUrl) {
            $site->sources()->create(['type' => 'google', 'label' => 'Google Business listing', 'url' => $googleUrl, 'platform' => 'google']);
        }

        foreach ($urls as $url) {
            $platform = LinkFetcher::platformFor($url);
            $site->sources()->create([
                'type' => $platform && $platform !== 'google' ? 'social' : ($platform === 'google' ? 'google' : 'link'),
                'url' => $url,
                'platform' => $platform,
                'label' => $platform ? ucfirst($platform) : parse_url($url, PHP_URL_HOST),
            ]);
        }

        foreach ($uploads as $file) {
            $path = $file->store("sites/{$site->id}", 'local');
            $site->sources()->create([
                'type' => 'file',
                'label' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    public function readPending(Site $site): void
    {
        foreach ($site->sources()->where('status', 'pending')->get() as $source) {
            try {
                $this->read($source);
            } catch (Throwable $e) {
                report($e);
                $source->update(['status' => 'failed', 'error' => $e->getMessage()]);
            }
        }
    }

    private function read(Source $source): void
    {
        switch ($source->type) {
            case 'notes':
                // The owner's own words are trusted, but still scanned in case they pasted something in.
                $this->finish($source, 'ok', $source->extracted_text);
                break;

            case 'file':
                $abs = Storage::disk('local')->path($source->path);
                if ($source->isImage()) {
                    $this->finish($source, 'ok', null, ['image' => true]);
                    break;
                }
                $text = $this->files->extract($abs, (string) $source->mime, (string) $source->label);
                $this->finish($source, $text ? 'ok' : 'failed', $text, [], $text ? null : 'No readable text found.');
                break;

            default: // link, social, google
                $r = $this->links->fetch($source->url);
                $this->finish($source, $r['status'], $r['text'], $r['meta'], $r['error']);
        }
    }

    private function finish(Source $source, string $status, ?string $text, array $meta = [], ?string $error = null): void
    {
        $flags = [];
        if ($text) {
            $flags = $this->scanner->scan($text);
            if ($flags) {
                $text = $this->scanner->redact($text);
            }
        }
        foreach ($meta['hidden_text'] ?? [] as $hidden) {
            foreach ($this->scanner->scan($hidden) as $hit) {
                $flags[] = 'Hidden on page: '.$hit;
            }
        }

        $source->update([
            'status' => $status,
            'extracted_text' => $text,
            'meta' => $meta ?: null,
            'injection_flags' => $flags ?: null,
            'error' => $error,
        ]);
    }
}
