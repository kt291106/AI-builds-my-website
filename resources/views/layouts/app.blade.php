<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Builds My Website')</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: { DEFAULT: '#141414', 2: '#3D3933' },
                        ivory: '#F6F3EE',
                        paper: '#FFFFFF',
                        line: '#E3DDD3',
                        muted: '#8A8379',
                        gold: { DEFAULT: '#A8834A', soft: '#F2EADC', dark: '#7A5C2E' },
                    },
                    fontFamily: {
                        display: ['Fraunces', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=Manrope:wght@600&display=swap" rel="stylesheet">
    <style>
        body { background: #F6F3EE; }

        /* Card hover: a quiet lift and a gold hairline drawn across the top. */
        .glow-card { position: relative; transition: transform .35s cubic-bezier(.2,.8,.2,1), box-shadow .35s, border-color .35s; }
        .glow-card::before { content: ""; position: absolute; left: 0; right: 0; top: -1px; height: 2px; background: #A8834A;
            transform: scaleX(0); transform-origin: left; transition: transform .45s cubic-bezier(.2,.8,.2,1); border-radius: 2px; pointer-events: none; }
        .glow-card:hover, .glow-card:focus-within { border-color: #CFC6B8; box-shadow: 0 22px 45px -28px rgba(20,20,20,.35); }
        .glow-card:hover { transform: translateY(-2px); }
        .glow-card:hover::before, .glow-card:focus-within::before, .glow-card.is-active::before { transform: scaleX(1); }

        /* Flip cards */
        .flip { perspective: 1200px; }
        .flip-inner { position: relative; height: 100%; transition: transform .8s cubic-bezier(.2,.8,.2,1); transform-style: preserve-3d; }
        .flip:hover .flip-inner, .flip:focus-within .flip-inner, .flip.flipped .flip-inner { transform: rotateY(180deg); }
        .flip-face { position: absolute; inset: 0; backface-visibility: hidden; -webkit-backface-visibility: hidden; border-radius: .5rem; }
        .flip-back { transform: rotateY(180deg); }

        /* Underline that grows on hover, for text links. */
        .link { background: linear-gradient(currentColor, currentColor) 0 100% / 0 1px no-repeat; transition: background-size .3s; }
        .link:hover { background-size: 100% 1px; }

        /* Scroll reveal */
        [data-reveal] { opacity: 0; transform: translateY(14px); transition: opacity .8s ease, transform .8s ease; }
        [data-reveal].revealed { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            [data-reveal] { opacity: 1; transform: none; }
        }
    </style>
    <style type="text/tailwindcss">
        .field { @apply w-full rounded-md border border-line bg-paper px-3.5 py-2.5 text-sm text-ink outline-none transition placeholder:text-muted/70 focus:border-ink; }
        .label { @apply mb-2 block text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-2; }
        .eyebrow { @apply text-[11px] font-semibold uppercase tracking-[0.22em] text-gold; }
        .btn { @apply inline-flex items-center justify-center gap-2 rounded-md px-5 py-2.5 text-sm font-semibold transition duration-200 active:translate-y-px disabled:pointer-events-none disabled:opacity-50; }
        .btn-primary { @apply btn border border-ink bg-ink text-paper hover:bg-black hover:shadow-[0_10px_24px_-14px_rgba(0,0,0,.7)]; }
        .btn-secondary { @apply btn border border-ink/25 bg-paper text-ink hover:border-ink; }
        .btn-danger { @apply btn border border-[#7A2E2E]/40 bg-paper text-[#7A2E2E] hover:border-[#7A2E2E] hover:bg-[#7A2E2E] hover:text-white; }
        .btn-gold { @apply btn border border-gold bg-gold text-white hover:border-gold-dark hover:bg-gold-dark; }
        .card { @apply rounded-lg border border-line bg-paper p-6; }
        .badge { @apply inline-flex items-center rounded-sm px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em]; }
        .chip { @apply inline-flex cursor-pointer items-center rounded-full border border-line bg-paper px-3 py-1.5 text-xs text-ink-2 transition hover:border-ink hover:text-ink; }
        .icon { @apply h-4 w-4 shrink-0; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen overflow-x-hidden font-sans text-ink antialiased">

<header class="sticky top-0 z-40 border-b border-line bg-ivory/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4">
        <a href="{{ route('home') }}" class="group flex items-center gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-sm bg-ink font-display text-lg font-semibold text-ivory transition group-hover:bg-gold">A</span>
            <span class="hidden font-display text-lg font-semibold tracking-tight sm:inline">AI Builds My Website</span>
        </a>
        <nav class="flex items-center gap-6 whitespace-nowrap text-sm font-medium">
            <a href="{{ route('dashboard') }}" class="link {{ request()->routeIs('dashboard') ? 'text-ink' : 'text-ink-2 hover:text-ink' }}">My websites</a>
            <a href="{{ route('home') }}" class="btn-primary !px-4 !py-2">New website</a>
        </nav>
    </div>
</header>

<main class="mx-auto @yield('main-width', 'max-w-7xl') px-5 py-10">
    @if (session('status'))
        <div class="mb-8 border-l-2 border-[#3F6B4A] bg-paper px-4 py-3 text-sm text-ink-2">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-8 border-l-2 border-[#7A2E2E] bg-paper px-4 py-3 text-sm text-[#7A2E2E]">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-8 border-l-2 border-[#7A2E2E] bg-paper px-4 py-3 text-sm text-[#7A2E2E]">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="border-t border-line">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-5 py-6 text-xs text-muted">
        <span class="font-display text-sm text-ink-2">AI Builds My Website</span>
        <span>Websites built only from facts you can stand behind.</span>
    </div>
</footer>

{{-- Overlay shown while the AI works (any form with data-busy) --}}
<div id="busy" class="fixed inset-0 z-50 hidden place-items-center bg-ink/70 backdrop-blur-sm">
    <div class="w-[24rem] max-w-[90vw] rounded-lg bg-paper p-8">
        <p class="eyebrow">In progress</p>
        <p class="mt-3 font-display text-2xl font-semibold" id="busy-title">Working</p>
        <p class="mt-2 h-5 text-sm text-ink-2 transition-opacity duration-300" id="busy-step">Reading your sources</p>
        <div class="mt-6 h-px overflow-hidden bg-line"><div class="h-px w-1/3 animate-[loading_1.6s_ease-in-out_infinite] bg-ink"></div></div>
    </div>
</div>
<style>@keyframes loading { 0% { transform: translateX(-100%); } 100% { transform: translateX(300%); } }</style>

<script>
    // Busy overlay with rotating step messages.
    const steps = ['Reading your files and links', 'Checking every fact against its source', 'Looking for conflicting details', 'Writing your website copy', 'Final checks'];
    document.querySelectorAll('form[data-busy]').forEach(f => f.addEventListener('submit', e => {
        if (e.defaultPrevented) return; // e.g. the user pressed Cancel on a confirm()
        document.getElementById('busy-title').textContent = f.dataset.busy || 'Working';
        const b = document.getElementById('busy'); b.classList.remove('hidden'); b.classList.add('grid');
        let i = 0; const el = document.getElementById('busy-step'); el.textContent = steps[0];
        setInterval(() => { el.style.opacity = 0; setTimeout(() => { el.textContent = steps[++i % steps.length]; el.style.opacity = 1; }, 300); }, 2800);
    }));

    // Tap to flip on touch screens.
    document.querySelectorAll('.flip').forEach(c => c.addEventListener('click', () => c.classList.toggle('flipped')));

    // Reveal on scroll.
    // Anything already on screen is shown straight away; the rest fades in on scroll.
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('revealed'); io.unobserve(e.target); } }), { threshold: 0, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('[data-reveal]').forEach(el => {
        el.style.transitionDelay = (el.dataset.reveal || 0) + 'ms';
        el.getBoundingClientRect().top < innerHeight ? el.classList.add('revealed') : io.observe(el);
    });
    // Safety net: never leave content hidden if the observer doesn't fire (e.g. background tabs).
    setTimeout(() => document.querySelectorAll('[data-reveal]:not(.revealed)').forEach(el => el.classList.add('revealed')), 2500);
</script>
@stack('scripts')
</body>
</html>
