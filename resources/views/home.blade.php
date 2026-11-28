@extends('layouts.app')

@php
    $steps = [
        ['Read', 'Your PDFs, price lists, photos, website and social links.', 'Text from PDF, Word and Excel files. Menus and signboards read from photos. Web pages, structured data and phone links. Social login walls are detected and reported, never bypassed.'],
        ['Verify', 'Every fact must be found in a source.', 'The AI proposes facts and cites where it found them. Plain code then checks each value really appears there. Anything it cannot find is rejected, and shown to you.'],
        ['Ask', 'When sources disagree, you decide.', 'Two phone numbers, several businesses with your name, a price that differs between menu and website: you get a simple question instead of a guess.'],
        ['Write', 'Copy written from verified facts only.', 'The writer never sees raw files, only the checked fact sheet. Prices, phone numbers and addresses are copied in by code. Unbacked claims are flagged for you.'],
        ['Publish', 'Refine in plain words, then go live.', 'In Live Studio, describe a change and watch the preview update. Undo at any time. One click gives you a public address.'],
    ];
@endphp

@section('content')
{{-- ===== Hero ===== --}}
<section class="grid gap-10 border-b border-line pb-14 pt-4 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <p class="eyebrow">Website builder for small businesses</p>
        <h1 class="mt-5 font-display text-5xl font-semibold leading-[1.02] tracking-tight sm:text-6xl lg:text-7xl">
            Your business, online.<br><span class="italic text-gold">Built only from facts.</span>
        </h1>
    </div>
    <div class="flex flex-col justify-end lg:col-span-4">
        <p class="text-lg leading-relaxed text-ink-2">
            Share your links, documents and photos. We read them, check every detail, ask you whenever something is unclear, and hand you a website ready to publish.
        </p>
    </div>
    <dl class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-3 lg:col-span-12">
        @foreach ([['Verified', 'Every fact traced to a source'], ['Never guessed', 'Missing details are marked, not invented'], ['About a minute', 'From your inputs to a draft site']] as [$k, $v])
            <div class="bg-paper px-6 py-5">
                <dt class="font-display text-2xl font-semibold">{{ $k }}</dt>
                <dd class="mt-1 text-sm text-muted">{{ $v }}</dd>
            </div>
        @endforeach
    </dl>
</section>

<div class="grid gap-10 pt-12 lg:grid-cols-12">
    {{-- ===== Form ===== --}}
    <form method="POST" action="{{ route('sites.store') }}" enctype="multipart/form-data" data-busy="Building your website" data-reveal="100"
          class="glow-card card space-y-7 !p-8 lg:col-span-7">
        @csrf
        <div class="border-b border-line pb-5">
            <p class="eyebrow">Step one</p>
            <h2 class="mt-2 font-display text-3xl font-semibold">Tell us about the business</h2>
            <p class="mt-1 text-sm text-muted">Only the name is required. The more you share, the richer the site.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="business_name">Business name</label>
                <input class="field" id="business_name" name="business_name" required maxlength="120" value="{{ old('business_name') }}" placeholder="ABC Bakery">
            </div>
            <div>
                <label class="label" for="city">City</label>
                <input class="field" id="city" name="city" maxlength="80" value="{{ old('city') }}" placeholder="Mumbai">
            </div>
        </div>

        <div>
            <label class="label" for="links">Website and social media</label>
            <textarea class="field" id="links" name="links" rows="3" placeholder="One per line — yourwebsite.com, instagram.com/yourshop">{{ old('links') }}</textarea>
            <p class="mt-2 text-xs text-muted">Some social networks block automated reading. We will tell you, and still link to them.</p>
        </div>

        <div>
            <label class="label" for="google_url">Google Business listing</label>
            <input class="field" id="google_url" name="google_url" type="url" value="{{ old('google_url') }}" placeholder="https://maps.app.goo.gl/…">
        </div>

        <div>
            <span class="label">Documents and photos</span>
            <label id="drop" for="files" class="group flex cursor-pointer flex-col items-center justify-center gap-2 rounded-md border border-dashed border-ink/25 bg-ivory/60 px-4 py-9 text-center transition hover:border-ink hover:bg-ivory">
                <svg class="h-6 w-6 text-ink-2 transition group-hover:-translate-y-0.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span class="text-sm font-medium">Drop files here, or <span class="underline underline-offset-4">browse</span></span>
                <span class="text-xs text-muted">PDF, DOCX, XLSX, CSV, TXT, JPG, PNG, WebP — up to 10 files, 10 MB each</span>
                <input class="sr-only" id="files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv,.md,.docx,.xlsx">
            </label>
            <ul id="file-list" class="mt-3 space-y-1.5"></ul>
        </div>

        <div>
            <label class="label" for="notes">Anything else <span class="normal-case tracking-normal text-muted">(optional)</span></label>
            <textarea class="field" id="notes" name="notes" rows="3" maxlength="5000" placeholder="Opening hours, what makes you different, delivery areas…">{{ old('notes') }}</textarea>
        </div>

        <button class="btn-primary group w-full !py-4 !text-base">
            Build my website
            <svg class="icon transition group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </button>
    </form>

    {{-- ===== Process (flip cards) ===== --}}
    <aside class="lg:col-span-5">
        <div class="flex items-end justify-between border-b border-line pb-4" data-reveal="150">
            <div>
                <p class="eyebrow">The process</p>
                <h2 class="mt-2 font-display text-3xl font-semibold">How it works</h2>
            </div>
            <span class="text-xs text-muted">Hover to read more</span>
        </div>

        <div class="mt-5 space-y-3">
            @foreach ($steps as $i => [$title, $front, $back])
                <div class="flip h-[7.25rem] cursor-pointer" data-reveal="{{ 200 + $i * 70 }}" tabindex="0">
                    <div class="flip-inner">
                        <div class="flip-face flex items-center gap-6 border border-line bg-paper px-6">
                            <span class="font-display text-4xl font-semibold text-gold">{{ sprintf('%02d', $i + 1) }}</span>
                            <div class="border-l border-line pl-6">
                                <p class="font-display text-xl font-semibold">{{ $title }}</p>
                                <p class="mt-0.5 text-sm text-ink-2">{{ $front }}</p>
                            </div>
                        </div>
                        <div class="flip-face flip-back flex items-center bg-ink px-6 text-sm leading-relaxed text-ivory/90">
                            {{ $back }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 border-l-2 border-gold bg-paper px-5 py-4" data-reveal="600">
            <p class="font-display text-lg font-semibold">The golden rule</p>
            <p class="mt-1 text-sm text-ink-2">We never invent facts. If your opening hours are unknown, the site says so, rather than making them up.</p>
        </div>

        @if ($mine->isNotEmpty())
            <div class="mt-6" data-reveal="650">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-display text-xl font-semibold">Recent sites</h2>
                    <a href="{{ route('dashboard') }}" class="link text-xs font-semibold uppercase tracking-[0.14em]">View all</a>
                </div>
                <ul class="divide-y divide-line">
                    @foreach ($mine->take(5) as $s)
                        <li class="flex items-center justify-between py-3">
                            <a class="link font-medium" href="{{ route('builder.show', $s) }}">{{ $s->business_name }}</a>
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
    // Drag and drop, plus a tidy list of chosen files.
    const drop = document.getElementById('drop'), input = document.getElementById('files'), list = document.getElementById('file-list');
    const kind = n => /\.(jpe?g|png|webp)$/i.test(n) ? 'Image' : (n.split('.').pop() || '').toUpperCase();
    const render = () => { list.innerHTML = ''; [...input.files].forEach(f => {
        const li = document.createElement('li');
        li.className = 'flex items-center justify-between rounded-md border border-line bg-paper px-3 py-2 text-xs';
        li.innerHTML = '<span class="truncate font-medium"></span><span class="ml-3 shrink-0 text-muted"></span>';
        li.children[0].textContent = f.name;
        li.children[1].textContent = `${kind(f.name)} · ${(f.size / 1024 / 1024).toFixed(1)} MB`;
        list.appendChild(li);
    }); };
    input.addEventListener('change', render);
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('!border-ink', '!bg-ivory'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('!border-ink', '!bg-ivory'); }));
    drop.addEventListener('drop', e => { input.files = e.dataTransfer.files; render(); });
</script>
@endpush
