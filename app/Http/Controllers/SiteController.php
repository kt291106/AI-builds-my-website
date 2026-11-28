<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Source;
use App\Services\Ai\AiUnavailableException;
use App\Services\Build\BuildPipeline;
use App\Services\Build\ChangeRequestService;
use App\Services\Build\FallbackBuilder;
use App\Services\Build\FactGuard;
use App\Services\Build\Prompts;
use App\Services\Build\SiteGenerator;
use App\Services\Build\WebSearcher;
use App\Services\Ingest\SourceIngestor;
use App\Support\FactProvenance;
use App\Support\SitePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class SiteController extends Controller
{
    public function create(Request $request)
    {
        $mine = Site::whereIn('edit_token', $request->session()->get('my_sites', []))->latest()->get();

        return view('home', compact('mine'));
    }

    public function store(Request $request, SourceIngestor $ingestor, BuildPipeline $pipeline)
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:120',
            'city' => 'nullable|string|max:80',
            'links' => 'nullable|string|max:3000',
            'google_url' => 'nullable|url|max:1000',
            'notes' => 'nullable|string|max:5000',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,txt,csv,md,docx,xlsx',
        ], [
            'files.*.mimes' => 'Files must be PDF, images (JPG/PNG/WebP), DOCX, XLSX, CSV or TXT.',
            'files.*.max' => 'Each file must be under 10 MB.',
        ]);

        $urls = $this->parseLinks($data['links'] ?? '');

        $site = Site::create([
            'business_name' => trim($data['business_name']),
            'city' => trim((string) ($data['city'] ?? '')) ?: null,
            'notes' => $data['notes'] ?? null,
        ]);

        $ingestor->addInputs($site, $urls, $data['google_url'] ?? null, $request->file('files', []));
        $request->session()->push('my_sites', $site->edit_token);

        $pipeline->run($site);

        return redirect()->route('builder.show', $site);
    }

    public function show(Site $site)
    {
        $site->load(['sources', 'clarifications']);

        return match ($site->status) {
            'needs_input' => view('builder.questions', ['site' => $site, 'questions' => $site->openQuestions()->get()]),
            'ai_failed', 'draft' => view('builder.failed', compact('site')),
            default => view('builder.editor', [
                'site' => $site,
                'palettes' => Prompts::PALETTES,
                'fonts' => Prompts::FONTS,
                'templates' => SitePresenter::TEMPLATES,
                'provenance' => FactProvenance::for($site),
                'regeneratable' => SiteGenerator::REGENERATABLE,
            ]),
        };
    }

    public function answer(Request $request, Site $site, WebSearcher $searcher, BuildPipeline $pipeline)
    {
        $answers = $request->input('answers', []);
        $custom = $request->input('custom', []);
        $skip = $request->input('skip', []);

        foreach ($site->openQuestions()->get() as $q) {
            $value = trim((string) ($custom[$q->id] ?? '')) ?: trim((string) ($answers[$q->id] ?? ''));
            if (isset($skip[$q->id]) || ($value === '' && $q->kind === 'missing')) {
                $q->update(['status' => 'skipped', 'answer' => null]);
                if ($q->kind === 'business_match') {
                    $searcher->applyAnswer($site, '__none__');
                }

                continue;
            }
            if ($value === '') {
                continue; // unanswered, keep asking
            }
            $q->update(['status' => 'answered', 'answer' => mb_substr($value, 0, 1000)]);
            if ($q->kind === 'business_match') {
                $searcher->applyAnswer($site, $value);
            }
        }

        if ($site->openQuestions()->exists()) {
            return back()->with('error', 'Please answer or skip each question.');
        }

        $pipeline->run($site);

        return redirect()->route('builder.show', $site);
    }

    public function retry(Site $site, BuildPipeline $pipeline)
    {
        $pipeline->run($site);

        return redirect()->route('builder.show', $site)
            ->with($site->status === 'ai_failed' ? 'error' : 'status', $site->status === 'ai_failed' ? 'The AI is still unavailable.' : 'Done!');
    }

    public function restart(Site $site, BuildPipeline $pipeline)
    {
        $pipeline->restart($site);

        return redirect()->route('builder.show', $site);
    }

    public function fallback(Site $site, FallbackBuilder $fallback)
    {
        $fallback->build($site);

        return redirect()->route('builder.show', $site)->with('status', 'Built a basic site without AI. You can regenerate with AI later.');
    }

    public function update(Request $request, Site $site, FactGuard $guard)
    {
        $request->validate([
            'new_images' => 'nullable|array|max:10',
            'new_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);
        $newImageIds = [];
        foreach ($request->file('new_images', []) as $file) {
            $newImageIds[] = $site->sources()->create([
                'type' => 'file', 'label' => $file->getClientOriginalName(), 'status' => 'ok',
                'path' => $file->store("sites/{$site->id}", 'local'), 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                'meta' => ['image' => true, 'added_in_editor' => true],
            ])->id;
        }

        $in = $request->input('content', []);
        $old = $site->content ?? [];
        $s = fn ($v, $max = 400) => mb_substr(trim(strip_tags((string) $v)), 0, $max);
        $lines = fn ($v, $max = 200) => collect(preg_split('/\r?\n/', (string) $v))->map(fn ($l) => $s($l, $max))->filter()->values()->all();

        $content = $old;
        $content['theme'] = [
            'template' => array_key_exists($in['theme']['template'] ?? '', SitePresenter::TEMPLATES) ? $in['theme']['template'] : ($old['theme']['template'] ?? 'classic'),
            'palette' => in_array($in['theme']['palette'] ?? '', Prompts::PALETTES, true) ? $in['theme']['palette'] : ($old['theme']['palette'] ?? 'ocean'),
            'font' => in_array($in['theme']['font'] ?? '', Prompts::FONTS, true) ? $in['theme']['font'] : ($old['theme']['font'] ?? 'modern'),
        ];
        $content['hidden'] = array_values(array_intersect(array_keys($in['hidden'] ?? []), SiteGenerator::SECTIONS));
        $content['hero'] = ['headline' => $s($in['hero']['headline'] ?? '', 80), 'subheadline' => $s($in['hero']['subheadline'] ?? '', 200), 'cta_text' => $s($in['hero']['cta_text'] ?? '', 30)];
        $content['about'] = ['heading' => $s($in['about']['heading'] ?? '', 80), 'body' => $s($in['about']['body'] ?? '', 1500)];
        $content['services'] = [
            'heading' => $s($in['services']['heading'] ?? '', 80),
            'intro' => $s($in['services']['intro'] ?? '', 300),
            'items' => collect($in['services']['items'] ?? [])
                ->reject(fn ($i) => ! empty($i['remove']) || trim((string) ($i['name'] ?? '')) === '')
                ->map(fn ($i) => ['name' => $s($i['name'], 100), 'description' => $s($i['description'] ?? '', 300), 'price' => $s($i['price'] ?? '', 40) ?: null])
                ->values()->all(),
        ];
        $content['highlights'] = ['heading' => $s($in['highlights']['heading'] ?? '', 80), 'items' => $lines($in['highlights']['items'] ?? '', 150)];
        $content['contact'] = [
            'heading' => $s($in['contact']['heading'] ?? '', 80),
            'blurb' => $s($in['contact']['blurb'] ?? '', 300),
            'phones' => $lines($in['contact']['phones'] ?? '', 30),
            'emails' => collect($lines($in['contact']['emails'] ?? '', 120))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->values()->all(),
            'address' => $s($in['contact']['address'] ?? '', 300) ?: null,
            'hours' => $s($in['contact']['hours'] ?? '', 400) ?: null,
            'show_map' => ! empty($in['contact']['show_map']),
            'show_missing' => ! empty($in['contact']['show_missing']),
        ];
        $validImages = $site->images()->pluck('id')->all();
        $chosen = array_values(array_intersect(array_map('intval', $in['gallery']['images'] ?? []), $validImages));
        $hero = $in['gallery']['hero'] ?? '';
        $content['gallery'] = [
            'heading' => $s($in['gallery']['heading'] ?? 'Gallery', 80),
            'images' => array_values(array_unique([...$chosen, ...$newImageIds])), // new uploads are shown by default
            'hero' => match (true) {
                $hero === '0' => 0,
                in_array((int) $hero, $validImages, true) => (int) $hero,
                default => null,
            },
        ];
        $content['seo'] = ['title' => $s($in['seo']['title'] ?? '', 70), 'description' => $s($in['seo']['description'] ?? '', 170)];

        // The owner is the source of truth: warnings disappear for sections they edited or ticked as checked.
        $acked = array_keys($in['ack'] ?? []);
        $fresh = $guard->check($content, $site->facts ?? []);
        $warnings = collect($fresh)->reject(fn ($w, $section) => in_array($section, $acked, true)
            || json_encode($content[$section] ?? null) !== json_encode($old[$section] ?? null))->all();

        $site->snapshot('Before manual edit');
        $site->update(['content' => $content, 'warnings' => $warnings ?: null]);

        return redirect()->route('builder.show', $site)->with('status', 'Saved.');
    }

    public function regenerate(Request $request, Site $site, string $section, SiteGenerator $generator)
    {
        try {
            $generator->regenerateSection($site, $section, $request->input('instruction'));

            return redirect()->to(route('builder.show', $site).'#section-'.$section)->with('status', ucfirst($section).' regenerated.');
        } catch (AiUnavailableException $e) {
            return redirect()->to(route('builder.show', $site).'#section-'.$section)->with('error', $e->getMessage().' Your current text was kept.');
        } catch (InvalidArgumentException $e) {
            abort(404);
        }
    }

    public function regenerateAll(Site $site, SiteGenerator $generator)
    {
        try {
            $site->snapshot('Before full regenerate');
            $generator->generate($site);
            $site->update(['built_without_ai' => false]);

            return redirect()->route('builder.show', $site)->with('status', 'Website regenerated.');
        } catch (AiUnavailableException $e) {
            return redirect()->route('builder.show', $site)->with('error', $e->getMessage().' Your current site was kept.');
        }
    }

    public function publish(Site $site)
    {
        if (! $site->content) {
            return back()->with('error', 'Nothing to publish yet.');
        }
        $site->update(['status' => 'published', 'published_at' => now()]);

        return redirect()->route('builder.show', $site)->with('status', 'Published! Your site is live at '.$site->publicUrl());
    }

    public function unpublish(Site $site)
    {
        $site->update(['status' => 'generated']);

        return redirect()->route('builder.show', $site)->with('status', 'Unpublished. The public link now shows "not found".');
    }

    public function preview(Site $site)
    {
        abort_unless($site->content, 404);

        return view('site.show', SitePresenter::data($site, preview: true));
    }

    public function publicShow(string $slug)
    {
        $site = Site::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('site.show', SitePresenter::data($site, preview: false));
    }

    /** Live Studio: preview the site and describe changes in plain words. */
    public function studio(Site $site)
    {
        if (! $site->content) {
            return redirect()->route('builder.show', $site);
        }

        return view('builder.studio', [
            'site' => $site,
            'history' => $site->changeRequests()->limit(30)->get()->reverse()->values(),
        ]);
    }

    public function studioApply(Request $request, Site $site, ChangeRequestService $changes)
    {
        $data = $request->validate(['instruction' => 'required|string|min:2|max:600']);
        abort_unless($site->content, 404);

        $cr = $changes->apply($site, $data['instruction']);

        return response()->json([
            'id' => $cr->id,
            'status' => $cr->status,
            'summary' => $cr->summary,
            'error' => $cr->error,
            'needs_info' => $cr->needs_info,
            'applied' => count($cr->operations ?? []),
            'rejected' => collect($cr->rejected ?? [])->pluck('reason')->all(),
            'warnings' => collect($site->refresh()->warnings ?? [])->flatten()->values()->all(),
        ]);
    }

    public function studioUndo(Site $site, ChangeRequestService $changes)
    {
        $ok = $changes->undo($site);

        return response()->json(['ok' => $ok, 'message' => $ok ? 'Undone — back to how it was before your last change.' : 'Nothing to undo.']);
    }

    public function dashboard(Request $request)
    {
        $sites = Site::whereIn('edit_token', $request->session()->get('my_sites', []))
            ->withCount(['sources', 'clarifications'])->latest()->get();

        return view('dashboard', compact('sites'));
    }

    public function media(Request $request, Source $source)
    {
        abort_unless($source->isImage(), 404);
        $site = $source->site;
        abort_unless($site->status === 'published' || hash_equals($site->edit_token, (string) $request->query('t')), 404);

        return response()->file(Storage::disk('local')->path($source->path), [
            'Content-Type' => $source->mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function parseLinks(string $raw): array
    {
        return collect(preg_split('/[\s,]+/', $raw))
            ->map(fn ($u) => trim($u))
            ->filter()
            ->map(fn ($u) => preg_match('#^https?://#i', $u) ? $u : 'https://'.$u)
            ->filter(fn ($u) => filter_var($u, FILTER_VALIDATE_URL))
            ->unique()->take(10)->values()->all();
    }
}
