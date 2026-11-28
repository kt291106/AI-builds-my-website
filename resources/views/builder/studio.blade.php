@extends('layouts.app')
@section('title', 'Live Studio — '.$site->business_name)
@section('main-width', 'max-w-[1600px]')

@php
    $suggestions = [
        'Make the headline shorter',
        'Switch to the Bold template',
        'Use the forest colour palette',
        'Make the About section warmer',
        'Hide the gallery',
        'Use an elegant serif font',
        'Change the button text to "Order now"',
    ];
@endphp

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
    <div>
        <a href="{{ route('builder.show', $site) }}" class="link text-xs font-semibold uppercase tracking-[0.14em] text-muted">Back to editor</a>
        <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight">Live Studio</h1>
        <p class="mt-1 text-ink-2">{{ $site->business_name }} — describe a change in your own words, see it instantly, undo at any time.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('builder.show', $site) }}" class="btn-secondary">Detailed editor</a>
        @if ($site->status === 'published')
            <a href="{{ $site->publicUrl() }}" target="_blank" class="btn-secondary">View live site</a>
        @else
            <form method="POST" action="{{ route('builder.publish', $site) }}">@csrf<button class="btn-primary">Publish</button></form>
        @endif
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    {{-- ===== Change requests ===== --}}
    <section class="card flex h-[calc(100vh-13rem)] min-h-[560px] min-w-0 flex-col !p-0 lg:col-span-4">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <div>
                <p class="font-display text-lg font-semibold">Design assistant</p>
                <p class="text-xs text-muted">Changes are checked before they are applied</p>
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
            <div class="mb-4 flex flex-wrap gap-1.5">
                @foreach ($suggestions as $s)<button type="button" class="chip" data-suggest="{{ $s }}">{{ $s }}</button>@endforeach
            </div>
            <form id="ask" class="relative">
                <textarea id="instruction" rows="3" maxlength="600" class="field resize-none pr-14" placeholder="For example: use a darker palette, and add that we are open 9am to 9pm every day"></textarea>
                <button id="send" class="btn-primary absolute bottom-2.5 right-2.5 !h-9 !w-9 !p-0" title="Apply (Ctrl+Enter)" aria-label="Apply change">
                    <svg class="icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </button>
            </form>
            <p class="mt-2 text-xs text-muted">Ctrl + Enter to apply</p>
        </div>
    </section>

    {{-- ===== Live preview ===== --}}
    <section class="min-w-0 lg:col-span-8">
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
                <iframe id="preview" src="{{ route('builder.preview', $site) }}" class="h-[calc(100vh-17rem)] min-h-[500px] w-full transition-opacity duration-300" title="Website preview"></iframe>
                <div id="frame-busy" class="absolute inset-0 hidden place-items-center bg-paper/70 backdrop-blur-[2px]">
                    <div class="w-64 rounded-md border border-line bg-paper px-5 py-4 text-center">
                        <p class="text-sm font-semibold">Applying your change</p>
                        <div class="mt-3 h-px overflow-hidden bg-line"><div class="h-px w-1/3 animate-[loading_1.6s_ease-in-out_infinite] bg-ink"></div></div>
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

    function addUser(text) {
        const n = document.getElementById('tpl-user').content.cloneNode(true);
        n.querySelector('[data-text]').textContent = text; thread.appendChild(n); scrollDown();
    }
    function addAi(html) {
        const n = document.getElementById('tpl-ai').content.cloneNode(true);
        const body = n.querySelector('[data-body]'); body.innerHTML = html; thread.appendChild(n); scrollDown(); return body;
    }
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

    // Device frames.
    const widths = { desktop: '100%', tablet: '820px', mobile: '390px' };
    document.querySelectorAll('.device').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.device').forEach(x => x.classList.remove('bg-ink', 'text-paper', 'hover:text-paper'));
        b.classList.add('bg-ink', 'text-paper', 'hover:text-paper');
        document.getElementById('frame-wrap').style.width = widths[b.dataset.device];
    }));
})();
</script>
@endpush
