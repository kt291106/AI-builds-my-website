@extends('layouts.app')
@section('title', 'Live Studio — '.$site->business_name)
@section('main-width', 'max-w-[1600px]')

@php
    $suggestions = [
        'Make the headline shorter and punchier',
        'Switch to the Bold template',
        'Use a green colour palette',
        'Make the About section warmer and friendlier',
        'Hide the gallery',
        'Use a more elegant serif font',
        'Make the call-to-action button say "Order now"',
    ];
@endphp

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('builder.show', $site) }}" class="btn-secondary !px-3" title="Back to editor">←</a>
        <div>
            <h1 class="font-display text-2xl font-bold">Live Studio <span class="text-gradient">· {{ $site->business_name }}</span></h1>
            <p class="text-sm text-slate-500">Describe a change in your own words. Watch it happen. Undo anytime.</p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('builder.show', $site) }}" class="btn-secondary">✎ Detailed editor</a>
        @if ($site->status === 'published')
            <a href="{{ $site->publicUrl() }}" target="_blank" class="btn-secondary">🌐 View live site</a>
        @else
            <form method="POST" action="{{ route('builder.publish', $site) }}">@csrf<button class="btn-primary">🚀 Publish</button></form>
        @endif
    </div>
</div>

<div class="grid gap-5 lg:grid-cols-12">
    {{-- ===== Change chat ===== --}}
    <section class="glow-card card flex h-[calc(100vh-11rem)] min-h-[560px] min-w-0 flex-col !p-0 lg:col-span-4">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <div class="flex items-center gap-2">
                <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span></span>
                <span class="text-sm font-semibold">AI design assistant</span>
            </div>
            <button id="undo" class="btn-secondary !px-3 !py-1.5 text-xs" title="Undo the last change">↶ Undo</button>
        </div>

        <div id="thread" class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
            <div class="flex gap-3">
                <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-fuchsia-600 text-sm text-white">✦</div>
                <div class="rounded-2xl rounded-tl-sm bg-slate-100/80 px-4 py-3 text-sm text-slate-700">
                    Hi! Tell me what to change — colours, layout, wording, which sections to show.
                    <span class="mt-2 block text-xs text-slate-500">I never invent facts: new prices, phone numbers or hours are only added if <b>you</b> type them here.</span>
                </div>
            </div>
            @foreach ($history as $h)
                @include('builder._studio_message', ['h' => $h])
            @endforeach
        </div>

        <div class="border-t border-slate-100 p-4">
            <div class="mb-3 flex flex-wrap gap-1.5" id="chips">
                @foreach ($suggestions as $s)<button type="button" class="chip" data-suggest="{{ $s }}">{{ $s }}</button>@endforeach
            </div>
            <form id="ask" class="relative">
                <textarea id="instruction" rows="3" maxlength="600" class="field resize-none pr-14" placeholder="e.g. “Use warm orange colours and add that we're open 9am–9pm every day”"></textarea>
                <button id="send" class="btn-primary absolute bottom-2.5 right-2.5 !h-10 !w-10 !p-0 !text-lg" title="Apply (Ctrl+Enter)">➤</button>
            </form>
            <p class="mt-2 text-xs text-slate-400">Ctrl + Enter to send</p>
        </div>
    </section>

    {{-- ===== Live preview ===== --}}
    <section class="min-w-0 lg:col-span-8">
        <div class="mb-3 flex items-center justify-between">
            <div class="inline-flex rounded-xl border border-slate-200 bg-white/80 p-1 shadow-sm backdrop-blur" role="tablist">
                @foreach (['desktop' => '🖥 Desktop', 'tablet' => '▭ Tablet', 'mobile' => '📱 Mobile'] as $k => $label)
                    <button type="button" data-device="{{ $k }}" class="device rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:text-violet-700 {{ $k === 'desktop' ? 'bg-violet-600 text-white hover:text-white shadow' : '' }}">{{ $label }}</button>
                @endforeach
            </div>
            <span id="updated" class="badge bg-emerald-100 text-emerald-700 opacity-0 transition-opacity duration-500">✓ Preview updated</span>
        </div>

        <div id="frame-wrap" class="mx-auto overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-violet-500/10 transition-all duration-500" style="width:100%">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                <span class="h-3 w-3 rounded-full bg-rose-400"></span><span class="h-3 w-3 rounded-full bg-amber-400"></span><span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                <span class="ml-3 flex-1 truncate rounded-lg bg-white px-3 py-1 text-xs text-slate-500 shadow-inner">{{ $site->publicUrl() }}</span>
            </div>
            <div class="relative">
                <iframe id="preview" src="{{ route('builder.preview', $site) }}" class="h-[calc(100vh-15rem)] min-h-[500px] w-full transition-opacity duration-300" title="Website preview"></iframe>
                <div id="frame-busy" class="absolute inset-0 hidden place-items-center bg-white/60 backdrop-blur-sm">
                    <div class="flex items-center gap-3 rounded-2xl bg-white px-5 py-3 text-sm font-semibold shadow-xl">
                        <span class="h-5 w-5 animate-spin rounded-full border-2 border-violet-200 border-t-violet-600"></span> Applying your change…
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<template id="tpl-user">
    <div class="flex justify-end"><div class="max-w-[85%] rounded-2xl rounded-tr-sm bg-gradient-to-br from-indigo-600 to-violet-600 px-4 py-2.5 text-sm text-white shadow" data-text></div></div>
</template>
<template id="tpl-ai">
    <div class="flex gap-3">
        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-fuchsia-600 text-sm text-white">✦</div>
        <div class="space-y-2 rounded-2xl rounded-tl-sm bg-slate-100/80 px-4 py-3 text-sm text-slate-700" data-body></div>
    </div>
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
        const typing = addAi('<span class="inline-flex gap-1"><span class="h-2 w-2 animate-bounce rounded-full bg-violet-400"></span><span class="h-2 w-2 animate-bounce rounded-full bg-violet-400 [animation-delay:.15s]"></span><span class="h-2 w-2 animate-bounce rounded-full bg-violet-400 [animation-delay:.3s]"></span></span>');
        try {
            const r = await fetch(@json(route('builder.studio.apply', $site)), {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ instruction: text }),
            });
            const d = await r.json();
            if (!r.ok) throw new Error(d.message || 'Request failed');
            let html = d.status === 'applied'
                ? `<p>${esc(d.summary)}</p><p class="text-xs font-semibold text-emerald-600">✓ ${d.applied} change${d.applied === 1 ? '' : 's'} applied</p>`
                : `<p class="text-rose-700">${esc(d.error || 'Nothing changed.')}</p>${d.summary ? `<p class="text-xs text-slate-500">${esc(d.summary)}</p>` : ''}`;
            if (d.rejected?.length) html += `<div class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800"><b>Skipped to protect your facts:</b><ul class="list-disc pl-4">${d.rejected.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>`;
            if (d.needs_info) html += `<div class="rounded-lg bg-sky-50 p-2 text-xs text-sky-800"><b>I need from you:</b> ${esc(d.needs_info)}</div>`;
            if (d.warnings?.length) html += `<div class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800"><b>Please check:</b> ${d.warnings.slice(0, 3).map(esc).join(' · ')}</div>`;
            typing.innerHTML = html;
            if (d.status === 'applied') reloadPreview();
        } catch (e) {
            typing.innerHTML = `<p class="text-rose-700">Couldn't apply that: ${esc(e.message)}. Your site is unchanged.</p>`;
        } finally { setBusy(false); input.focus(); scrollDown(); }
    }

    document.getElementById('ask').addEventListener('submit', e => { e.preventDefault(); apply(input.value); });
    input.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); apply(input.value); } });
    document.querySelectorAll('[data-suggest]').forEach(c => c.addEventListener('click', () => { input.value = c.dataset.suggest; input.focus(); }));

    document.getElementById('undo').addEventListener('click', async () => {
        setBusy(true);
        const r = await fetch(@json(route('builder.studio.undo', $site)), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token } });
        const d = await r.json(); setBusy(false);
        addAi(`<p>${d.ok ? '↶ ' : ''}${esc(d.message)}</p>`);
        if (d.ok) reloadPreview();
    });

    // Device frames.
    const widths = { desktop: '100%', tablet: '820px', mobile: '390px' };
    document.querySelectorAll('.device').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.device').forEach(x => x.classList.remove('bg-violet-600', 'text-white', 'hover:text-white', 'shadow'));
        b.classList.add('bg-violet-600', 'text-white', 'hover:text-white', 'shadow');
        document.getElementById('frame-wrap').style.width = widths[b.dataset.device];
    }));
})();
</script>
@endpush
