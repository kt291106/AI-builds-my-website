@extends('layouts.app')
@section('title', 'My websites')

@php
    $stats = [
        ['Websites', $sites->count()],
        ['Published', $sites->where('status', 'published')->count()],
        ['Awaiting answers', $sites->where('status', 'needs_input')->count()],
        ['Sources read', $sites->sum('sources_count')],
    ];
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-8">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1 class="mt-2 font-display text-5xl font-semibold tracking-tight">My websites</h1>
        <p class="mt-2 text-ink-2">Every site you have built in this browser.</p>
    </div>
    <a href="{{ route('home') }}" class="btn-primary">New website</a>
</div>

<dl class="mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line lg:grid-cols-4">
    @foreach ($stats as [$label, $n])
        <div class="bg-paper px-6 py-6">
            <dt class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}</dt>
            <dd class="mt-2 font-display text-5xl font-semibold" data-count="{{ $n }}">{{ $n }}</dd>
        </div>
    @endforeach
</dl>

@if ($sites->isEmpty())
    <div class="card mt-8 py-20 text-center" data-reveal>
        <p class="font-display text-3xl font-semibold">No websites yet</p>
        <p class="mt-2 text-ink-2">Tell us about a business and we will draft its site in about a minute.</p>
        <a href="{{ route('home') }}" class="btn-primary mt-8">Build your first website</a>
    </div>
@else
    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($sites as $i => $s)
            @php $tpl = $s->content['theme']['template'] ?? null; @endphp
            <article class="glow-card card group flex flex-col overflow-hidden !p-0" data-reveal="{{ $i * 60 }}">
                {{-- Live thumbnail of the site --}}
                <div class="relative h-44 overflow-hidden border-b border-line bg-ivory">
                    @if ($s->content)
                        <iframe src="{{ route('builder.preview', $s) }}" loading="lazy" tabindex="-1" aria-hidden="true"
                                class="pointer-events-none absolute left-0 top-0 h-[700px] w-[1280px] origin-top-left scale-[0.3] transition duration-700 group-hover:scale-[0.31]"></iframe>
                    @else
                        <div class="grid h-full place-items-center font-display text-lg italic text-muted">Not built yet</div>
                    @endif
                    <div class="absolute right-3 top-3">@include('builder._status', ['status' => $s->status])</div>
                </div>

                <div class="flex flex-1 flex-col p-6">
                    <h2 class="truncate font-display text-2xl font-semibold">{{ $s->business_name }}</h2>
                    <p class="mt-0.5 text-sm text-muted">{{ $s->city ?: '—' }}@if ($s->category) · {{ ucfirst($s->category) }}@endif</p>

                    <dl class="mt-5 grid grid-cols-3 border-y border-line py-3 text-center">
                        <div><dd class="font-display text-xl font-semibold">{{ $s->sources_count }}</dd><dt class="text-[10px] uppercase tracking-[0.14em] text-muted">Sources</dt></div>
                        <div class="border-x border-line"><dd class="font-display text-xl font-semibold">{{ $s->clarifications_count }}</dd><dt class="text-[10px] uppercase tracking-[0.14em] text-muted">Questions</dt></div>
                        <div><dd class="font-display text-xl font-semibold">{{ $tpl ? ucfirst($tpl) : '—' }}</dd><dt class="text-[10px] uppercase tracking-[0.14em] text-muted">Template</dt></div>
                    </dl>

                    @if ($s->status === 'published')
                        <a href="{{ $s->publicUrl() }}" target="_blank" class="link mt-4 self-start truncate text-sm text-ink-2">{{ str_replace(['http://', 'https://'], '', $s->publicUrl()) }}</a>
                    @endif

                    <div class="mt-auto flex gap-2 pt-6">
                        <a href="{{ route('builder.show', $s) }}" class="btn-primary flex-1">Open</a>
                        @if ($s->content)
                            <a href="{{ route('builder.studio', $s) }}" class="btn-secondary">Studio</a>
                            <a href="{{ route('builder.preview', $s) }}" target="_blank" class="btn-secondary">Preview</a>
                        @endif
                    </div>
                    <p class="mt-4 text-xs text-muted">Updated {{ $s->updated_at->diffForHumans() }}</p>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script>
    // Count-up for the stat numbers.
    document.querySelectorAll('[data-count]').forEach(el => {
        const end = +el.dataset.count; if (!end) return;
        let n = 0; const step = Math.max(1, Math.ceil(end / 24));
        const t = setInterval(() => { n = Math.min(end, n + step); el.textContent = n; if (n >= end) clearInterval(t); }, 35);
    });
</script>
@endpush
