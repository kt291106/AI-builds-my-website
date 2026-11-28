@extends('layouts.app')
@section('title', 'Edit — '.$site->business_name)

@php
    $c = $site->content ?? [];
    $f = $site->facts ?? [];
    $images = $site->sources->filter->isImage();
    $published = $site->status === 'published';
@endphp

@section('content')
{{-- Top bar --}}
<div class="mb-8 flex flex-col gap-5 border-b border-line pb-8 lg:flex-row lg:items-end lg:justify-between">
    <div>
        <p class="eyebrow">Editor</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="font-display text-4xl font-semibold tracking-tight">{{ $site->business_name }}</h1>
            @include('builder._status', ['status' => $site->status])
        </div>
        @if ($published)
            <p class="mt-2 text-sm text-ink-2">Live at <a class="link font-medium text-ink" href="{{ $site->publicUrl() }}" target="_blank">{{ $site->publicUrl() }}</a></p>
        @else
            <p class="mt-2 text-sm text-muted">Will be published at {{ $site->publicUrl() }}</p>
        @endif
    </div>
    <div class="flex flex-wrap gap-2">
        <a class="btn-secondary" href="{{ route('builder.preview', $site) }}" target="_blank">Preview</a>
        <form method="POST" action="{{ route('builder.regenerateAll', $site) }}" data-busy="Rewriting your website"
              onsubmit="return confirm('Rewrite all text with AI? Your manual edits will be replaced (a backup version is saved).')">
            @csrf <button class="btn-secondary">Regenerate all</button>
        </form>
        @if ($published)
            <form method="POST" action="{{ route('builder.unpublish', $site) }}">@csrf <button class="btn-danger">Unpublish</button></form>
        @else
            <form method="POST" action="{{ route('builder.publish', $site) }}"
                  @if ($site->warnings) onsubmit="return confirm('Some sections still have unchecked warnings. Publish anyway?')" @endif>
                @csrf <button class="btn-primary">Publish</button>
            </form>
        @endif
    </div>
</div>

@if ($site->built_without_ai)
    <div class="mb-6 border-l-2 border-gold bg-paper px-4 py-3 text-sm text-ink-2">
        This is a basic version built without AI. When the AI is available again, use <b>Regenerate all</b>, or
        <form class="inline" method="POST" action="{{ route('builder.restart', $site) }}" data-busy="Re-reading your sources">@csrf<button class="link font-semibold text-ink">re-read all sources</button></form>.
    </div>
@endif

<a href="{{ route('builder.studio', $site) }}" class="glow-card group mb-8 flex flex-col justify-between gap-4 rounded-lg bg-ink px-7 py-6 text-ivory sm:flex-row sm:items-center">
    <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-gold">Live Studio</p>
        <p class="mt-1 font-display text-2xl font-semibold">Change your site by simply describing it.</p>
        <p class="mt-1 text-sm text-ivory/70">“Use a darker palette”, “shorter headline”, “we are open 9 to 9 daily” — see it live, undo at any time.</p>
    </div>
    <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-md border border-ivory/30 px-4 py-2 text-sm font-semibold transition group-hover:border-gold group-hover:bg-gold sm:self-auto">
        Open Studio
        <svg class="icon transition group-hover:transtone-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
    </span>
</a>

{{-- Empty forms that the per-section regenerate controls attach to (forms can't be nested). --}}
@foreach ($regeneratable as $sec)
    <form id="regen-{{ $sec }}" method="POST" action="{{ route('builder.regenerate', [$site, $sec]) }}" data-busy="Regenerating {{ $sec }}…">@csrf</form>
@endforeach

<div class="grid gap-6 lg:grid-cols-12">
    <form method="POST" action="{{ route('builder.update', $site) }}" enctype="multipart/form-data" class="space-y-6 lg:col-span-7">
        @csrf @method('PUT')

        <x-section :site="$site" name="theme" title="Look & feel" :hideable="false">
            <div>
                <label class="label">Template</label>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($templates as $key => $desc)
                        <label class="cursor-pointer rounded-lg border border-stone-200 p-3 text-sm hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-ivory">
                            <input type="radio" name="content[theme][template]" value="{{ $key }}" class="mr-1" @checked(($c['theme']['template'] ?? 'classic') === $key)>
                            <b>{{ ucfirst($key) }}</b>
                            <span class="mt-1 block text-xs text-stone-500">{{ \Illuminate\Support\Str::after($desc, '— ') }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Colour palette</label>
                    <select class="field" name="content[theme][palette]">
                        @foreach ($palettes as $p)<option value="{{ $p }}" @selected(($c['theme']['palette'] ?? '') === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Font style</label>
                    <select class="field" name="content[theme][font]">
                        @foreach ($fonts as $fo)<option value="{{ $fo }}" @selected(($c['theme']['font'] ?? '') === $fo)>{{ ucfirst($fo) }}</option>@endforeach
                    </select>
                </div>
            </div>
        </x-section>

        <x-section :site="$site" name="hero" title="Top banner" :regeneratable="$regeneratable" :hideable="false">
            <div><label class="label">Headline</label><input class="field" name="content[hero][headline]" maxlength="80" value="{{ $c['hero']['headline'] ?? '' }}"></div>
            <div><label class="label">Sub-headline</label><textarea class="field" name="content[hero][subheadline]" rows="2" maxlength="200">{{ $c['hero']['subheadline'] ?? '' }}</textarea></div>
            <div><label class="label">Button text</label><input class="field" name="content[hero][cta_text]" maxlength="30" value="{{ $c['hero']['cta_text'] ?? '' }}"></div>
        </x-section>

        <x-section :site="$site" name="about" title="About" :regeneratable="$regeneratable">
            <div><label class="label">Heading</label><input class="field" name="content[about][heading]" maxlength="80" value="{{ $c['about']['heading'] ?? '' }}"></div>
            <div><label class="label">Text</label><textarea class="field" name="content[about][body]" rows="5" maxlength="1500">{{ $c['about']['body'] ?? '' }}</textarea></div>
        </x-section>

        <x-section :site="$site" name="services" title="Products & services" :regeneratable="$regeneratable">
            <div><label class="label">Heading</label><input class="field" name="content[services][heading]" maxlength="80" value="{{ $c['services']['heading'] ?? '' }}"></div>
            <div><label class="label">Intro</label><input class="field" name="content[services][intro]" maxlength="300" value="{{ $c['services']['intro'] ?? '' }}"></div>
            <div id="service-rows" class="space-y-3">
                @foreach (($c['services']['items'] ?? []) as $i => $item)
                    @include('builder._service_row', ['i' => $i, 'item' => $item])
                @endforeach
            </div>
            <template id="service-template">@include('builder._service_row', ['i' => '__I__', 'item' => []])</template>
            <button type="button" class="btn-secondary" onclick="addService()">+ Add item</button>
        </x-section>

        <x-section :site="$site" name="highlights" title="Highlights" :regeneratable="$regeneratable">
            <div><label class="label">Heading</label><input class="field" name="content[highlights][heading]" maxlength="80" value="{{ $c['highlights']['heading'] ?? '' }}"></div>
            <div><label class="label">Points (one per line)</label><textarea class="field" name="content[highlights][items]" rows="4">{{ implode("\n", $c['highlights']['items'] ?? []) }}</textarea></div>
        </x-section>

        <x-section :site="$site" name="gallery" title="Photos">
            <div><label class="label">Heading</label><input class="field" name="content[gallery][heading]" maxlength="80" value="{{ $c['gallery']['heading'] ?? 'Gallery' }}"></div>
            @php $heroChoice = $c['gallery']['hero'] ?? null; @endphp
            @if ($images->isEmpty())
                <p class="text-sm text-stone-500">No photos yet. Add some below — the first one becomes the banner.</p>
            @else
                <p class="text-xs text-stone-500">Tick photos to show them. Pick one as the banner (top of the page).</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($images as $img)
                        <div class="overflow-hidden rounded-lg border border-stone-200">
                            <img src="{{ route('media', $img) }}?t={{ $site->edit_token }}" alt="" class="aspect-square w-full object-cover">
                            <div class="space-y-1 p-2 text-xs">
                                <label class="flex items-center gap-1"><input type="checkbox" name="content[gallery][images][]" value="{{ $img->id }}" @checked(in_array($img->id, $c['gallery']['images'] ?? []))> Show</label>
                                <label class="flex items-center gap-1"><input type="radio" name="content[gallery][hero]" value="{{ $img->id }}" @checked((string) $heroChoice === (string) $img->id)> Banner</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-4 text-xs text-stone-600">
                    <label class="flex items-center gap-1"><input type="radio" name="content[gallery][hero]" value="" @checked($heroChoice === null)> Banner: first shown photo</label>
                    <label class="flex items-center gap-1"><input type="radio" name="content[gallery][hero]" value="0" @checked($heroChoice === 0)> No banner photo</label>
                </div>
            @endif
            <div>
                <label class="label">Add photos</label>
                <input type="file" name="new_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="field file:mr-3 file:rounded-md file:border-0 file:bg-ivory file:px-3 file:py-1 file:text-ink">
                <p class="mt-1 text-xs text-stone-500">Uploaded when you click Save.</p>
            </div>
        </x-section>

        <x-section :site="$site" name="contact" title="Contact" :regeneratable="$regeneratable">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Heading</label><input class="field" name="content[contact][heading]" maxlength="80" value="{{ $c['contact']['heading'] ?? '' }}"></div>
                <div><label class="label">Intro line</label><input class="field" name="content[contact][blurb]" maxlength="300" value="{{ $c['contact']['blurb'] ?? '' }}"></div>
                <div><label class="label">Phone numbers (one per line)</label><textarea class="field" name="content[contact][phones]" rows="2">{{ implode("\n", $c['contact']['phones'] ?? []) }}</textarea></div>
                <div><label class="label">Emails (one per line)</label><textarea class="field" name="content[contact][emails]" rows="2">{{ implode("\n", $c['contact']['emails'] ?? []) }}</textarea></div>
                <div><label class="label">Address</label><textarea class="field" name="content[contact][address]" rows="2">{{ $c['contact']['address'] ?? '' }}</textarea></div>
                <div><label class="label">Opening hours</label><textarea class="field" name="content[contact][hours]" rows="2">{{ $c['contact']['hours'] ?? '' }}</textarea></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="content[contact][show_map]" value="1" @checked($c['contact']['show_map'] ?? false)> Show a map of the address</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="content[contact][show_missing]" value="1" @checked($c['contact']['show_missing'] ?? true)> Show “not provided” for missing phone, address or hours (instead of hiding them)</label>
        </x-section>

        <x-section :site="$site" name="seo" title="Search engine listing" :regeneratable="$regeneratable" :hideable="false">
            <div><label class="label">Page title</label><input class="field" name="content[seo][title]" maxlength="70" value="{{ $c['seo']['title'] ?? '' }}"></div>
            <div><label class="label">Description</label><textarea class="field" name="content[seo][description]" rows="2" maxlength="170">{{ $c['seo']['description'] ?? '' }}</textarea></div>
        </x-section>

        <div class="sticky bottom-4 z-10">
            <button class="btn-primary w-full py-3 shadow-lg">Save changes</button>
        </div>
    </form>

    <aside class="space-y-6 lg:col-span-5">
        <div class="card p-0">
            <div class="flex items-center justify-between border-b border-stone-100 px-4 py-2 text-sm">
                <span class="font-semibold">Live preview</span>
                <span class="text-xs text-stone-500">Save to refresh</span>
            </div>
            <iframe src="{{ route('builder.preview', $site) }}" class="h-[520px] w-full rounded-b-xl" title="Preview"></iframe>
        </div>

        <div class="card">
            <p class="eyebrow">Provenance</p><h2 class="mt-1 font-display text-2xl font-semibold">Facts we used</h2>
            <p class="mt-1 text-xs text-stone-500">Only these facts were given to the AI. Anything missing is shown as “not provided”, never made up.</p>
            <div class="mt-2 flex flex-wrap gap-1">
                @foreach (\App\Support\FactProvenance::KINDS as [$kl, $kc])<span class="badge {{ $kc }}">{{ $kl }}</span>@endforeach
            </div>
            @php
                $badges = function (array $entry) {
                    return collect($entry['kinds'])->map(fn ($k) => '<span class="badge '.\App\Support\FactProvenance::KINDS[$k][1].'" title="'.e(implode(', ', $entry['sources'])).'">'.e(\App\Support\FactProvenance::KINDS[$k][0]).'</span>')->implode(' ');
                };
            @endphp
            <dl class="mt-4 space-y-3 text-sm">
                <div class="grid grid-cols-3 gap-2"><dt class="text-stone-500">Type</dt><dd class="col-span-2 {{ ($f['category'] ?? null) ? '' : 'italic text-stone-400' }}">{{ ($f['category'] ?? null) ?: 'not provided' }}</dd></div>
                @foreach (['phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'hours' => 'Hours', 'website' => 'Website', 'year_founded' => 'Founded', 'owner_name' => 'Owner'] as $k => $label)
                    <div class="grid grid-cols-3 gap-2">
                        <dt class="text-stone-500">{{ $label }}</dt>
                        <dd class="col-span-2 space-y-1">
                            @forelse ($provenance[$k] ?? [] as $entry)
                                <div><span class="break-words">{{ $entry['value'] }}</span> {!! $badges($entry) !!}</div>
                            @empty
                                <span class="italic text-stone-400">not provided</span>
                            @endforelse
                        </dd>
                    </div>
                @endforeach
            </dl>
            @foreach (['services' => 'Products & services', 'highlights' => 'Highlights'] as $k => $label)
                @if (!empty($provenance[$k]))
                    <details class="mt-3 text-sm" @if ($k === 'services') open @endif>
                        <summary class="cursor-pointer font-medium text-stone-700">{{ $label }} ({{ count($provenance[$k]) }})</summary>
                        <ul class="mt-2 space-y-1">
                            @foreach ($provenance[$k] as $entry)<li>{{ $entry['value'] }} {!! $badges($entry) !!}</li>@endforeach
                        </ul>
                    </details>
                @endif
            @endforeach
            @if (!empty($site->raw_facts['dropped']))
                <details class="mt-3 text-xs text-stone-500">
                    <summary class="cursor-pointer">{{ count($site->raw_facts['dropped']) }} AI suggestions rejected (not found in any source)</summary>
                    <ul class="mt-1 list-disc pl-4">
                        @foreach (array_slice($site->raw_facts['dropped'], 0, 15) as $d)<li>{{ $d['field'] }}: “{{ \Illuminate\Support\Str::limit($d['value'], 80) }}”</li>@endforeach
                    </ul>
                </details>
            @endif
            @php $answered = $site->clarifications->where('status', '!=', 'open'); @endphp
            @if ($answered->isNotEmpty())
                <details class="mt-3 text-xs text-stone-500">
                    <summary class="cursor-pointer">Your answers ({{ $answered->count() }})</summary>
                    <ul class="mt-1 list-disc pl-4">
                        @foreach ($answered as $q)<li>{{ $q->question }} <b>{{ $q->status === 'skipped' ? 'skipped' : collect($q->options)->firstWhere('value', $q->answer)['label'] ?? $q->answer }}</b></li>@endforeach
                    </ul>
                </details>
            @endif
            <form method="POST" action="{{ route('builder.restart', $site) }}" class="mt-4" data-busy="Re-reading your sources…"
                  onsubmit="return confirm('Re-read all sources and ask the questions again? Your current text stays until regenerated.')">
                @csrf <button class="text-xs text-ink underline">Re-read sources & re-check facts</button>
            </form>
        </div>

        @include('builder._sources')
    </aside>
</div>
@endsection

@push('scripts')
<script>
    let serviceIndex = {{ count($c['services']['items'] ?? []) }};
    function addService() {
        const html = document.getElementById('service-template').innerHTML.replaceAll('__I__', serviceIndex++);
        document.getElementById('service-rows').insertAdjacentHTML('beforeend', html);
    }
</script>
@endpush
