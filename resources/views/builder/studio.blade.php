@extends('layouts.app')
@section('title', $site->business_name.' — Studio')
@section('main-width', 'max-w-[1600px]')

@php
    $published = $site->status === 'published';
    $warnings = collect($site->warnings ?? [])->flatten()->unique()->values();
    $suggestions = [
        'Make the headline shorter',
        'Switch to the Bold template',
        'Use the forest colour palette',
        'Make the About section warmer',
        'Hide the gallery',
        'Use an elegant serif font',
    ];
    $sections = [
        'all' => 'The whole website',
        'hero' => 'Top banner',
        'about' => 'About',
        'services' => 'Products and services',
        'highlights' => 'Highlights',
        'contact' => 'Contact',
        'seo' => 'Search engine listing',
    ];
    $badge = fn (array $entry) => collect($entry['kinds'])->map(fn ($k) =>
        '<span class="badge '.\App\Support\FactProvenance::KINDS[$k][1].'" title="'.e(implode(', ', $entry['sources'])).'">'.e(\App\Support\FactProvenance::KINDS[$k][0]).'</span>')->implode(' ');
@endphp

@section('content')
{{-- ===== Header ===== --}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
    <div>
        <p class="eyebrow">Your website</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="font-display text-4xl font-semibold tracking-tight">{{ $site->business_name }}</h1>
            @include('builder._status', ['status' => $site->status])
        </div>
        <p class="mt-2 text-sm text-ink-2">
            {{ $published ? 'Live at' : 'Will be published at' }}
            @if ($published)<a class="link font-medium text-ink" href="{{ $site->publicUrl() }}" target="_blank">{{ $site->publicUrl() }}</a>@else<span class="text-muted">{{ $site->publicUrl() }}</span>@endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('builder.preview', $site) }}" target="_blank" class="btn-secondary">Open preview</a>
        @if ($published)
            <form method="POST" action="{{ route('builder.unpublish', $site) }}">@csrf<button class="btn-danger">Unpublish</button></form>
        @else
            <form method="POST" action="{{ route('builder.publish', $site) }}"
                  @if ($warnings->isNotEmpty()) onsubmit="return confirm('Some text may not be backed by your sources (see “Please check”). Publish anyway?')" @endif>
                @csrf<button class="btn-primary">Publish</button>
            </form>
        @endif
    </div>
</div>

@if ($site->built_without_ai)
    <div class="mb-6 border-l-2 border-gold bg-paper px-4 py-3 text-sm text-ink-2">
        This is a basic version built without AI. When the AI is available again, choose <b>The whole website</b> under “Regenerate with AI”.
    </div>
@endif

@if ($warnings->isNotEmpty())
    <div class="mb-6 border-l-2 border-gold bg-paper px-4 py-3 text-sm text-ink-2">
        <p class="font-semibold text-ink">Please check</p>
        <p class="mt-1">The text below may not be backed by your sources. Ask the assistant to change it, or leave it if it is true.</p>
        <ul class="mt-2 list-disc pl-5">@foreach ($warnings->take(5) as $w)<li>Text {{ $w }}</li>@endforeach</ul>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-12">
    {{-- ===== Left: tools ===== --}}
    <div class="min-w-0 space-y-6 lg:col-span-5">

        {{-- 1. Describe changes --}}
        <section class="card flex h-[540px] flex-col !p-0">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <div>
                    <p class="font-display text-xl font-semibold">Design assistant</p>
                    <p class="text-xs text-muted">Describe a change. It is checked before it is applied.</p>
                </div>
                <button id="undo" class="btn-secondary !px-3 !py-1.5 text-xs" title="Undo the last change">Undo</button>
            </div>

            <div id="thread" class="flex-1 space-y-5 overflow-y-auto px-5 py-5">
                <div class="max-w-[90%] border-l-2 border-gold bg-ivory px-4 py-3 text-sm text-ink-2">
                    Tell me what to change: colours, layout, wording, which sections to show.
                    <span class="mt-2 block text-xs text-muted">I never invent facts. New prices, phone numbers or opening hours are only added if you type them here.</span>
                </div>
                @foreach ($history as $h)
                    @include('builder._studio_message', ['h' => $h])
                @endforeach
            </div>

            <div class="border-t border-line p-5">
                <div class="mb-3 flex flex-wrap gap-1.5">
                    @foreach ($suggestions as $s)<button type="button" class="chip" data-suggest="{{ $s }}">{{ $s }}</button>@endforeach
                </div>
                <form id="ask" class="relative">
                    <textarea id="instruction" rows="2" maxlength="600" class="field resize-none pr-14" placeholder="For example: use a darker palette, and add that we are open 9am to 9pm every day"></textarea>
                    <button id="send" class="btn-primary absolute bottom-2 right-2 !h-9 !w-9 !p-0" title="Apply (Ctrl+Enter)" aria-label="Apply change">
                        <svg class="icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </button>
                </form>
            </div>
        </section>

        {{-- 2. Look & feel: instant, no AI --}}
        @php
            $theme = $site->content['theme'] ?? [];
            $paletteNames = ['ocean' => 'Navy', 'forest' => 'Forest', 'sunset' => 'Terracotta', 'berry' => 'Claret', 'slate' => 'Noir', 'gold' => 'Champagne'];
            $templateInfo = ['classic' => ['Classic', 'Calm and trustworthy'], 'bold' => ['Bold', 'Big type, strong photos'], 'menu' => ['Menu', 'Warm, with a price list']];
            $fontInfo = [
                'serif' => ['Elegant', 'Fraunces, Georgia, serif', 'Classic serif headings'],
                'modern' => ['Modern', 'Inter, Arial, sans-serif', 'Clean and neutral'],
                'friendly' => ['Friendly', 'Manrope, Arial, sans-serif', 'Soft and approachable'],
            ];
            $active = 'border-ink ring-1 ring-ink';
        @endphp
        <section class="card" id="look">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-display text-xl font-semibold">Look &amp; feel</p>
                    <p class="mt-1 text-xs text-muted">Click to apply. The preview updates instantly.</p>
                </div>
                <span id="look-saved" class="badge bg-[#E7EFE7] text-[#2F4A32] opacity-0 transition-opacity duration-300">Saved</span>
            </div>

            <p class="label mt-5">Colour palette</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach (\App\Support\SitePresenter::PALETTES as $key => [$main, $dark, $soft, $bg])
                    <button type="button" data-theme="palette" data-value="{{ $key }}"
                            class="theme-opt rounded-md border border-line bg-paper p-2 text-left transition hover:border-ink {{ ($theme['palette'] ?? 'ocean') === $key ? $active : '' }}">
                        <span class="flex h-9 overflow-hidden rounded-sm border border-black/5">
                            <span class="flex-[2]" style="background: {{ $main }}"></span>
                            <span class="flex-1" style="background: {{ $dark }}"></span>
                            <span class="flex-1" style="background: {{ $soft }}"></span>
                        </span>
                        <span class="mt-1.5 block text-xs font-semibold">{{ $paletteNames[$key] ?? ucfirst($key) }}</span>
                    </button>
                @endforeach
            </div>

            <p class="label mt-5">Layout</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($templateInfo as $key => [$name, $desc])
                    <button type="button" data-theme="template" data-value="{{ $key }}"
                            class="theme-opt rounded-md border border-line bg-paper px-3 py-2.5 text-left transition hover:border-ink {{ ($theme['template'] ?? 'classic') === $key ? $active : '' }}">
                        <span class="block font-display text-base font-semibold">{{ $name }}</span>
                        <span class="block text-[11px] leading-snug text-muted">{{ $desc }}</span>
                    </button>
                @endforeach
            </div>

            <p class="label mt-5">Typography</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($fontInfo as $key => [$name, $family, $desc])
                    <button type="button" data-theme="font" data-value="{{ $key }}"
                            class="theme-opt rounded-md border border-line bg-paper px-3 py-2.5 text-left transition hover:border-ink {{ ($theme['font'] ?? 'modern') === $key ? $active : '' }}">
                        <span class="block text-2xl font-semibold leading-none" style="font-family: {{ $family }}">Aa</span>
                        <span class="mt-1.5 block text-xs font-semibold">{{ $name }}</span>
                        <span class="block text-[11px] leading-snug text-muted">{{ $desc }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 3. Regenerate with AI --}}
        <form method="POST" action="{{ route('builder.regenerateAll', $site) }}" class="card" data-busy="Rewriting with AI"
              onsubmit="return this.section.value !== 'all' || confirm('Rewrite all the text on your website? A backup is saved, and Undo is not affected.')">
            @csrf
            <p class="font-display text-xl font-semibold">Regenerate with AI</p>
            <p class="mt-1 text-xs text-muted">Get a fresh version of one section, or the whole site. Only verified facts are used.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="section">Section</label>
                    <select class="field" id="section" name="section">
                        @foreach ($sections as $k => $label)<option value="{{ $k }}" @selected($k === 'about')>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="regen-instruction">Style <span class="normal-case tracking-normal text-muted">(optional)</span></label>
                    <input class="field" id="regen-instruction" name="instruction" maxlength="300" placeholder="Shorter, warmer, more formal…">
                </div>
            </div>
            <button class="btn-secondary mt-4 w-full">Regenerate</button>
        </form>

        {{-- 4. Photos --}}
        <form method="POST" action="{{ route('builder.photos', $site) }}" enctype="multipart/form-data" class="card" data-busy="Uploading photos">
            @csrf
            <p class="font-display text-xl font-semibold">Photos</p>
            <p class="mt-1 text-xs text-muted">{{ $images->count() }} {{ \Illuminate\Support\Str::plural('photo', $images->count()) }}. The first one shown becomes the banner. To hide photos, ask the assistant to “hide the gallery”.</p>
            @if ($images->isNotEmpty())
                <div class="mt-4 grid grid-cols-5 gap-2">
                    @foreach ($images->take(10) as $img)
                        <img src="{{ route('media', $img) }}?t={{ $site->edit_token }}" alt="" class="aspect-square w-full rounded-sm object-cover">
                    @endforeach
                </div>
            @endif
            <div class="mt-4 flex gap-2">
                <input type="file" name="photos[]" multiple required accept=".jpg,.jpeg,.png,.webp" class="field file:mr-3 file:rounded-sm file:border-0 file:bg-ivory file:px-3 file:py-1 file:text-ink">
                <button class="btn-secondary shrink-0">Add</button>
            </div>
        </form>

        {{-- 5. Facts and where they came from --}}
        <details class="card group" open>
            <summary class="flex cursor-pointer list-none items-center justify-between">
                <span><span class="eyebrow">Provenance</span><span class="mt-1 block font-display text-xl font-semibold">Facts we used</span></span>
                <span class="text-xs text-muted group-open:hidden">Show</span><span class="hidden text-xs text-muted group-open:inline">Hide</span>
            </summary>
            <p class="mt-2 text-xs text-muted">Only these facts were given to the AI. Anything missing is shown as “not provided”, never made up. Hover a label to see the exact source.</p>
            <dl class="mt-4 divide-y divide-line text-sm">
                @foreach (['phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'hours' => 'Hours', 'year_founded' => 'Founded', 'owner_name' => 'Owner'] as $k => $label)
                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-muted">{{ $label }}</dt>
                        <dd class="col-span-2 space-y-1">
                            @forelse ($provenance[$k] ?? [] as $entry)
                                <div><span class="break-words">{{ $entry['value'] }}</span> {!! $badge($entry) !!}</div>
                            @empty
                                <span class="italic text-muted">not provided</span>
                            @endforelse
                        </dd>
                    </div>
                @endforeach
            </dl>
            @foreach (['services' => 'Products and services', 'highlights' => 'Highlights'] as $k => $label)
                @if (!empty($provenance[$k]))
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer font-medium">{{ $label }} ({{ count($provenance[$k]) }})</summary>
                        <ul class="mt-2 space-y-1.5">@foreach ($provenance[$k] as $entry)<li>{{ $entry['value'] }} {!! $badge($entry) !!}</li>@endforeach</ul>
                    </details>
                @endif
            @endforeach
            @if (!empty($site->raw_facts['dropped']))
                <details class="mt-3 text-xs text-muted">
                    <summary class="cursor-pointer">{{ count($site->raw_facts['dropped']) }} AI suggestions rejected because no source contained them</summary>
                    <ul class="mt-1 list-disc pl-4">@foreach (array_slice($site->raw_facts['dropped'], 0, 15) as $d)<li>{{ $d['field'] }}: “{{ \Illuminate\Support\Str::limit($d['value'], 80) }}”</li>@endforeach</ul>
                </details>
            @endif
        </details>

        {{-- 6. Sources --}}
        @include('builder._sources')
    </div>

    {{-- ===== Right: live preview ===== --}}
    <section class="min-w-0 lg:col-span-7">
        <div class="lg:sticky lg:top-24">
            <div class="mb-3 flex items-center justify-between">
                <div class="inline-flex overflow-hidden rounded-md border border-line bg-paper" role="tablist">
                    @foreach (['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile'] as $k => $label)
                        <button type="button" data-device="{{ $k }}" class="device border-r border-line px-4 py-2 text-xs font-semibold uppercase tracking-[0.12em] text-ink-2 transition last:border-r-0 hover:text-ink {{ $k === 'desktop' ? 'bg-ink text-paper hover:text-paper' : '' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <span id="updated" class="badge bg-[#E7EFE7] text-[#2F4A32] opacity-0 transition-opacity duration-500">Preview updated</span>
            </div>
            <div id="frame-wrap" class="mx-auto overflow-hidden rounded-lg border border-line bg-paper shadow-[0_30px_60px_-40px_rgba(20,20,20,.45)] transition-all duration-500" style="width:100%">
                <div class="flex items-center gap-3 border-b border-line bg-ivory px-4 py-2.5">
                    <span class="flex gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-line"></span><span class="h-2.5 w-2.5 rounded-full bg-line"></span><span class="h-2.5 w-2.5 rounded-full bg-line"></span></span>
                    <span class="flex-1 truncate rounded-sm border border-line bg-paper px-3 py-1 text-xs text-muted">{{ $site->publicUrl() }}</span>
                </div>
                <div class="relative">
                    <iframe id="preview" src="{{ route('builder.preview', $site) }}" class="h-[calc(100vh-12rem)] min-h-[520px] w-full transition-opacity duration-300" title="Website preview"></iframe>
                    <div id="frame-busy" class="absolute inset-0 hidden place-items-center bg-paper/70 backdrop-blur-[2px]">
                        <div class="w-64 rounded-md border border-line bg-paper px-5 py-4 text-center">
                            <p class="text-sm font-semibold">Applying your change</p>
                            <div class="mt-3 h-px overflow-hidden bg-line"><div class="h-px w-1/3 animate-[loading_1.6s_ease-in-out_infinite] bg-ink"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<template id="tpl-user">
    <div class="flex justify-end"><div class="max-w-[85%] rounded-md bg-ink px-4 py-2.5 text-sm text-ivory" data-text></div></div>
</template>
<template id="tpl-ai">
    <div class="max-w-[90%] space-y-2 border-l-2 border-gold bg-ivory px-4 py-3 text-sm text-ink-2" data-body></div>
</template>
@endsection

@push('scripts')
<script>
(() => {
    const token = document.querySelector('meta[name=csrf-token]').content;
    const thread = document.getElementById('thread');
    const input = document.getElementById('instruction');
    const send = document.getElementById('send');
    const frame = document.getElementById('preview');
    const scrollDown = () => thread.scrollTo({ top: thread.scrollHeight, behavior: 'smooth' });
    scrollDown();

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const addUser = text => { const n = document.getElementById('tpl-user').content.cloneNode(true); n.querySelector('[data-text]').textContent = text; thread.appendChild(n); scrollDown(); };
    const addAi = html => { const n = document.getElementById('tpl-ai').content.cloneNode(true); const b = n.querySelector('[data-body]'); b.innerHTML = html; thread.appendChild(n); scrollDown(); return b; };

    function reloadPreview() {
        frame.style.opacity = .35;
        frame.addEventListener('load', () => {
            frame.style.opacity = 1;
            const u = document.getElementById('updated'); u.style.opacity = 1; setTimeout(() => u.style.opacity = 0, 2200);
        }, { once: true });
        frame.contentWindow.location.reload();
    }
    function setBusy(b) {
        send.disabled = b; input.disabled = b;
        const fb = document.getElementById('frame-busy'); fb.classList.toggle('hidden', !b); fb.classList.toggle('grid', b);
    }

    async function apply(text) {
        text = text.trim(); if (!text) return;
        addUser(text); input.value = ''; setBusy(true);
        const pending = addAi('<span class="text-muted">Working on it…</span>');
        try {
            const r = await fetch(@json(route('builder.studio.apply', $site)), {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ instruction: text }),
            });
            const d = await r.json();
            if (!r.ok) throw new Error(d.message || 'Request failed');
            let html = d.status === 'applied'
                ? `<p class="text-ink">${esc(d.summary)}</p><p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-[#3F6B4A]">${d.applied} change${d.applied === 1 ? '' : 's'} applied</p>`
                : `<p class="text-[#7A2E2E]">${esc(d.error || 'Nothing changed.')}</p>${d.summary ? `<p class="text-xs text-muted">${esc(d.summary)}</p>` : ''}`;
            if (d.rejected?.length) html += `<div class="border-t border-line pt-2 text-xs"><p class="font-semibold text-ink">Not applied, to protect your facts</p><ul class="mt-1 list-disc pl-4">${d.rejected.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>`;
            if (d.needs_info) html += `<div class="border-t border-line pt-2 text-xs"><p class="font-semibold text-ink">I need from you</p><p>${esc(d.needs_info)}</p></div>`;
            if (d.warnings?.length) html += `<div class="border-t border-line pt-2 text-xs"><p class="font-semibold text-gold-dark">Please check</p><p>${d.warnings.slice(0, 3).map(esc).join(' · ')}</p></div>`;
            pending.innerHTML = html;
            if (d.status === 'applied') reloadPreview();
        } catch (e) {
            pending.innerHTML = `<p class="text-[#7A2E2E]">That change could not be applied: ${esc(e.message)}. Your site is unchanged.</p>`;
        } finally { setBusy(false); input.focus(); scrollDown(); }
    }

    document.getElementById('ask').addEventListener('submit', e => { e.preventDefault(); apply(input.value); });
    input.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); apply(input.value); } });
    document.querySelectorAll('[data-suggest]').forEach(c => c.addEventListener('click', () => { input.value = c.dataset.suggest; input.focus(); }));

    document.getElementById('undo').addEventListener('click', async () => {
        setBusy(true);
        const r = await fetch(@json(route('builder.studio.undo', $site)), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token } });
        const d = await r.json(); setBusy(false);
        addAi(`<p>${esc(d.message)}</p>`);
        if (d.ok) reloadPreview();
    });

    // Look & feel: save the choice, mark it active, refresh the preview.
    const activeCls = ['border-ink', 'ring-1', 'ring-ink'];
    document.querySelectorAll('.theme-opt').forEach(btn => btn.addEventListener('click', async () => {
        const kind = btn.dataset.theme;
        document.querySelectorAll(`.theme-opt[data-theme="${kind}"]`).forEach(b => b.classList.remove(...activeCls));
        btn.classList.add(...activeCls);
        try {
            const r = await fetch(@json(route('builder.theme', $site)), {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ [kind]: btn.dataset.value }),
            });
            if (!r.ok) throw new Error();
            const s = document.getElementById('look-saved'); s.style.opacity = 1; setTimeout(() => s.style.opacity = 0, 1500);
            reloadPreview();
        } catch { alert('That change could not be saved. Please try again.'); }
    }));

    const widths = { desktop: '100%', tablet: '820px', mobile: '390px' };
    document.querySelectorAll('.device').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.device').forEach(x => x.classList.remove('bg-ink', 'text-paper', 'hover:text-paper'));
        b.classList.add('bg-ink', 'text-paper', 'hover:text-paper');
        document.getElementById('frame-wrap').style.width = widths[b.dataset.device];
    }));
})();
</script>
@endpush
