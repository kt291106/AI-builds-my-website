@extends('layouts.app')
@section('title', 'My websites')

@php
    $stats = [
        ['Websites', $sites->count(), '🌐', 'from-indigo-500 to-violet-500'],
        ['Published', $sites->where('status', 'published')->count(), '🚀', 'from-emerald-500 to-teal-500'],
        ['Need your answers', $sites->where('status', 'needs_input')->count(), '🙋', 'from-amber-500 to-orange-500'],
        ['Sources read', $sites->sum('sources_count'), '📚', 'from-fuchsia-500 to-pink-500'],
    ];
    $tplIcon = ['menu' => '🍰', 'bold' => '⚡', 'classic' => '🏛️'];
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
    <div>
        <h1 class="font-display text-3xl font-bold">My <span class="text-gradient">websites</span></h1>
        <p class="mt-1 text-sm text-slate-500">Every site you've built in this browser.</p>
    </div>
    <a href="{{ route('home') }}" class="btn-primary">✦ New website</a>
</div>

<div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ($stats as $i => [$label, $n, $icon, $grad])
        <div class="glow-card card group" data-tilt="6" data-reveal="{{ $i * 70 }}">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-md transition group-hover:scale-110 group-hover:rotate-6">{{ $icon }}</span>
            </div>
            <p class="mt-2 font-display text-4xl font-bold" data-count="{{ $n }}">{{ $n }}</p>
        </div>
    @endforeach
</div>

@if ($sites->isEmpty())
    <div class="glow-card card mt-6 py-20 text-center" data-reveal>
        <div class="mx-auto grid h-20 w-20 animate-bounce place-items-center rounded-3xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 text-3xl text-white shadow-xl">✦</div>
        <p class="mt-6 font-display text-xl font-bold">No websites yet</p>
        <p class="mt-1 text-sm text-slate-500">Tell us about a business and we'll build its site in about a minute.</p>
        <a href="{{ route('home') }}" class="btn-primary mt-6">Build my first website</a>
    </div>
@else
    <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($sites as $i => $s)
            @php $tpl = $s->content['theme']['template'] ?? null; @endphp
            <div class="glow-card card group flex flex-col !p-0" data-tilt="5" data-reveal="{{ $i * 60 }}">
                {{-- Mini live thumbnail of the site --}}
                <div class="relative h-40 overflow-hidden rounded-t-2xl border-b border-slate-100 bg-gradient-to-br from-indigo-50 to-fuchsia-50">
                    @if ($s->content)
                        <iframe src="{{ route('builder.preview', $s) }}" loading="lazy" tabindex="-1" aria-hidden="true"
                                class="pointer-events-none absolute left-0 top-0 h-[640px] w-[1280px] origin-top-left scale-[0.3] transition duration-700 group-hover:scale-[0.32]"></iframe>
                    @else
                        <div class="grid h-full place-items-center text-4xl opacity-60">✦</div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-white/90 via-transparent to-transparent"></div>
                    <div class="absolute right-3 top-3">@include('builder._status', ['status' => $s->status])</div>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <h2 class="truncate font-display text-lg font-bold transition group-hover:text-violet-700">{{ $s->business_name }}</h2>
                    <p class="text-sm text-slate-500">{{ $s->city ?: '—' }}@if ($s->category) · {{ ucfirst($s->category) }}@endif</p>

                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-xs text-slate-500">
                        <div class="rounded-xl bg-slate-50/80 p-2 transition group-hover:bg-violet-50"><dd class="text-base font-bold text-slate-800">{{ $s->sources_count }}</dd><dt>sources</dt></div>
                        <div class="rounded-xl bg-slate-50/80 p-2 transition group-hover:bg-violet-50"><dd class="text-base font-bold text-slate-800">{{ $s->clarifications_count }}</dd><dt>questions</dt></div>
                        <div class="rounded-xl bg-slate-50/80 p-2 transition group-hover:bg-violet-50"><dd class="text-base font-bold text-slate-800">{{ $tpl ? ($tplIcon[$tpl] ?? '').' '.ucfirst($tpl) : '—' }}</dd><dt>template</dt></div>
                    </dl>

                    @if ($s->status === 'published')
                        <a href="{{ $s->publicUrl() }}" target="_blank" class="mt-4 truncate text-sm font-medium text-violet-700 hover:underline">🌐 {{ $s->publicUrl() }}</a>
                    @endif

                    <div class="mt-auto flex gap-2 pt-5">
                        <a href="{{ route('builder.show', $s) }}" class="btn-primary flex-1">Open</a>
                        @if ($s->content)
                            <a href="{{ route('builder.studio', $s) }}" class="btn-secondary" title="Live Studio">✨</a>
                            <a href="{{ route('builder.preview', $s) }}" target="_blank" class="btn-secondary" title="Preview">↗</a>
                        @endif
                    </div>
                    <p class="mt-3 text-xs text-slate-400">Updated {{ $s->updated_at->diffForHumans() }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script>
    // Count-up animation for the stat numbers.
    document.querySelectorAll('[data-count]').forEach(el => {
        const end = +el.dataset.count; if (!end) return;
        let n = 0; const step = Math.max(1, Math.ceil(end / 30));
        const t = setInterval(() => { n = Math.min(end, n + step); el.textContent = n; if (n >= end) clearInterval(t); }, 30);
    });
</script>
@endpush
