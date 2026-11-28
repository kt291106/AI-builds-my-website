@extends('layouts.app')

@php
    $steps = [
        ['📥', 'Read', 'Your PDFs, price lists, photos, website and social links.', 'Text from PDFs, Word and Excel files. Menus and signboards read from photos. Web pages, schema.org data and tel: links. Instagram & Facebook login walls are detected — never bypassed.'],
        ['🔎', 'Verify', 'Every fact must be found in a source.', 'The AI proposes facts and cites a source. Plain PHP then checks each value really appears there. Anything it can\'t find is rejected — and shown to you.'],
        ['🙋', 'Ask', 'If sources disagree, you decide.', 'Two phone numbers? Several businesses with your name? A price that differs between your menu and website? You get a simple question instead of a guess.'],
        ['✍️', 'Write', 'AI writes copy from verified facts only.', 'The writer never sees raw files — only the checked fact sheet. Prices, phones and addresses are copied in by code. Unbacked claims like “best in town” are flagged.'],
        ['🚀', 'Publish', 'Tweak by just saying it, then go live.', 'Use Live Studio — “make it green”, “shorter headline” — with instant preview and undo. One click gives you a public link.'],
    ];
@endphp

@section('content')
{{-- ===== Hero ===== --}}
<section class="relative pb-10 pt-6 text-center" data-reveal>
    <span class="inline-flex items-center gap-2 rounded-full border border-violet-200 bg-white/70 px-4 py-1.5 text-xs font-semibold text-violet-700 shadow-sm backdrop-blur">
        <span class="relative flex h-2 w-2"><span class="absolute h-full w-full animate-ping rounded-full bg-violet-400 opacity-75"></span><span class="relative h-2 w-2 rounded-full bg-violet-500"></span></span>
        Powered by Gemini · Zero invented facts
    </span>
    <h1 class="mx-auto mt-6 max-w-4xl font-display text-4xl font-bold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
        Tell us what you have.<br><span class="text-gradient">We'll build your website.</span>
    </h1>
    <p class="mx-auto mt-6 max-w-2xl text-lg text-slate-600">
        Share any mix of links, files and photos. We read them, check every fact, ask you when unsure — and hand you a site that's ready to publish.
    </p>
    <div class="mt-8 flex flex-wrap justify-center gap-3 text-sm">
        @foreach (['⚡ Ready in about a minute', '🛡️ Facts verified against sources', '🎨 3 templates, picked for your business'] as $pill)
            <span class="rounded-full border border-white/80 bg-white/70 px-4 py-2 font-medium text-slate-700 shadow-sm backdrop-blur">{{ $pill }}</span>
        @endforeach
    </div>
</section>

<div class="grid gap-8 lg:grid-cols-5">
    {{-- ===== Form ===== --}}
    <form method="POST" action="{{ route('sites.store') }}" enctype="multipart/form-data" data-busy="Building your website…" data-reveal="100"
          class="glow-card card space-y-6 !p-7 lg:col-span-3">
        @csrf
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-violet-100 text-lg">🏪</span>
            <div>
                <h2 class="font-display text-xl font-bold">Your business</h2>
                <p class="text-sm text-slate-500">Only the name is required. The more you share, the better the site.</p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="business_name">Business name *</label>
                <input class="field" id="business_name" name="business_name" required maxlength="120" value="{{ old('business_name') }}" placeholder="e.g. ABC Bakery">
            </div>
            <div>
                <label class="label" for="city">City</label>
                <input class="field" id="city" name="city" maxlength="80" value="{{ old('city') }}" placeholder="e.g. Mumbai">
            </div>
        </div>

        <div>
            <label class="label" for="links">Website & social media links</label>
            <textarea class="field" id="links" name="links" rows="3" placeholder="One per line: yourwebsite.com, instagram.com/yourshop, facebook.com/yourshop">{{ old('links') }}</textarea>
            <p class="mt-1.5 text-xs text-slate-500">Some social sites block automated reading — we'll tell you, and still link to them.</p>
        </div>

        <div>
            <label class="label" for="google_url">Google Business listing</label>
            <input class="field" id="google_url" name="google_url" type="url" value="{{ old('google_url') }}" placeholder="https://maps.app.goo.gl/…">
        </div>

        {{-- Drag & drop upload zone --}}
        <div>
            <label class="label">Files — brochure PDF, price list, menu, photos</label>
            <label id="drop" for="files" class="group flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-violet-200 bg-violet-50/40 px-4 py-8 text-center transition hover:border-violet-400 hover:bg-violet-50">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-2xl shadow-sm transition group-hover:-translate-y-1 group-hover:scale-110">📎</span>
                <span class="text-sm font-semibold text-slate-700">Drop files here or <span class="text-violet-700 underline">browse</span></span>
                <span class="text-xs text-slate-500">PDF, DOCX, XLSX, CSV, TXT, JPG, PNG, WebP · up to 10 files, 10 MB each</span>
                <input class="sr-only" id="files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv,.md,.docx,.xlsx">
            </label>
            <ul id="file-list" class="mt-3 flex flex-wrap gap-2"></ul>
        </div>

        <div>
            <label class="label" for="notes">Anything else? <span class="font-normal text-slate-400">(optional)</span></label>
            <textarea class="field" id="notes" name="notes" rows="3" maxlength="5000" placeholder="Opening hours, what makes you special, delivery areas…">{{ old('notes') }}</textarea>
        </div>

        <button class="btn-primary group w-full !py-4 !text-base">
            <span class="transition group-hover:rotate-12 group-hover:scale-125">✦</span> Build my website
        </button>
    </form>

    {{-- ===== Side: flip cards + your sites ===== --}}
    <aside class="space-y-4 lg:col-span-2">
        <div class="flex items-end justify-between" data-reveal="150">
            <h2 class="font-display text-xl font-bold">How it works</h2>
            <span class="text-xs text-slate-500">Hover a card to flip it ↻</span>
        </div>
        @foreach ($steps as $i => [$icon, $title, $front, $back])
            <div class="flip h-[7.5rem] cursor-pointer" data-reveal="{{ 200 + $i * 80 }}" tabindex="0">
                <div class="flip-inner">
                    <div class="flip-face flex items-center gap-4 border border-white bg-white p-4 shadow-[0_8px_30px_rgba(15,23,42,0.06)]">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-50 to-fuchsia-50 text-2xl shadow-inner">{{ $icon }}</span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-violet-500">Step {{ $i + 1 }}</p>
                            <p class="font-display text-lg font-bold">{{ $title }}</p>
                            <p class="text-sm text-slate-600">{{ $front }}</p>
                        </div>
                    </div>
                    <div class="flip-face flip-back flex items-center bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-4 text-sm leading-snug text-white shadow-xl">
                        {{ $back }}
                    </div>
                </div>
            </div>
        @endforeach

        <div class="card border-amber-200/70 !bg-amber-50/70" data-reveal="650">
            <p class="font-display font-bold text-amber-900">🛡️ The golden rule</p>
            <p class="mt-1 text-sm text-amber-900/80">We never invent facts. Missing opening hours show as “not provided” — never made up.</p>
        </div>

        @if ($mine->isNotEmpty())
            <div class="card" data-reveal="700">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold">Your recent sites</h2>
                    <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-violet-700 hover:underline">View all →</a>
                </div>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($mine->take(5) as $s)
                        <li class="flex items-center justify-between py-2">
                            <a class="font-medium text-slate-800 transition hover:translate-x-1 hover:text-violet-700" href="{{ route('builder.show', $s) }}">{{ $s->business_name }}</a>
                            @include('builder._status', ['status' => $s->status])
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </aside>
</div>
@endsection

@push('scripts')
<script>
    // Drag & drop + file chips.
    const drop = document.getElementById('drop'), input = document.getElementById('files'), list = document.getElementById('file-list');
    const icon = n => /\.(jpe?g|png|webp)$/i.test(n) ? '🖼️' : /\.pdf$/i.test(n) ? '📄' : /\.(xlsx|csv)$/i.test(n) ? '📊' : '📝';
    const render = () => { list.innerHTML = ''; [...input.files].forEach(f => {
        const li = document.createElement('li');
        li.className = 'inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-700 shadow-sm ring-1 ring-slate-200';
        li.textContent = `${icon(f.name)} ${f.name} · ${(f.size / 1024 / 1024).toFixed(1)} MB`; list.appendChild(li);
    }); };
    input.addEventListener('change', render);
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('!border-violet-500', '!bg-violet-100', 'scale-[1.01]'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('!border-violet-500', '!bg-violet-100', 'scale-[1.01]'); }));
    drop.addEventListener('drop', e => { input.files = e.dataTransfer.files; render(); });
</script>
@endpush
