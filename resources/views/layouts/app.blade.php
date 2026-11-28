<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Builds My Website')</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: Inter, system-ui, sans-serif; }
        .font-display { font-family: 'Space Grotesk', Inter, sans-serif; }

        /* ---------- Animated aurora background ---------- */
        .aurora { position: fixed; inset: 0; z-index: -1; overflow: hidden; background: #f8f7ff; }
        .aurora::after { content: ""; position: absolute; inset: 0;
            background-image: linear-gradient(rgba(99,102,241,.06) 1px, transparent 1px), linear-gradient(90deg, rgba(99,102,241,.06) 1px, transparent 1px);
            background-size: 44px 44px; mask-image: radial-gradient(ellipse at top, #000 30%, transparent 75%); }
        .blob { position: absolute; border-radius: 9999px; filter: blur(80px); opacity: .45; animation: float 18s ease-in-out infinite; }
        @keyframes float { 0%,100% { transform: translate(0,0) scale(1); } 33% { transform: translate(40px,-30px) scale(1.08); } 66% { transform: translate(-30px,25px) scale(.95); } }

        /* ---------- Gradient text ---------- */
        .text-gradient { background: linear-gradient(90deg,#4f46e5,#9333ea,#db2777,#4f46e5); background-size: 300% auto;
            -webkit-background-clip: text; background-clip: text; color: transparent; animation: shine 6s linear infinite; }
        @keyframes shine { to { background-position: 300% center; } }

        /* ---------- Glow card: animated conic border + mouse spotlight ---------- */
        @property --angle { syntax: '<angle>'; initial-value: 0deg; inherits: false; }
        .glow-card { position: relative; isolation: isolate; }
        .glow-card::before { content: ""; position: absolute; inset: -1.5px; border-radius: inherit; padding: 1.5px; pointer-events: none;
            background: conic-gradient(from var(--angle), #6366f1, #a855f7, #ec4899, #06b6d4, #6366f1);
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor; mask-composite: exclude;
            opacity: 0; transition: opacity .35s; animation: spin 4s linear infinite; }
        .glow-card::after { content: ""; position: absolute; inset: 0; border-radius: inherit; pointer-events: none; z-index: -1;
            background: radial-gradient(420px circle at var(--mx, 50%) var(--my, 50%), rgba(139,92,246,.13), transparent 45%);
            opacity: 0; transition: opacity .35s; }
        .glow-card:hover::before, .glow-card:focus-within::before, .glow-card.is-active::before { opacity: 1; }
        .glow-card:hover::after { opacity: 1; }
        @keyframes spin { to { --angle: 360deg; } }

        /* ---------- 3D tilt (JS sets the transform) ---------- */
        [data-tilt] { transform-style: preserve-3d; transition: transform .25s ease, box-shadow .25s ease; will-change: transform; }
        [data-tilt]:hover { box-shadow: 0 25px 50px -12px rgba(79,70,229,.25); }

        /* ---------- Flip cards ---------- */
        .flip { perspective: 1000px; }
        .flip-inner { position: relative; height: 100%; transition: transform .7s cubic-bezier(.2,.8,.2,1); transform-style: preserve-3d; }
        .flip:hover .flip-inner, .flip:focus-within .flip-inner, .flip.flipped .flip-inner { transform: rotateY(180deg); }
        .flip-face { position: absolute; inset: 0; backface-visibility: hidden; -webkit-backface-visibility: hidden; border-radius: 1rem; }
        .flip-back { transform: rotateY(180deg); }

        /* ---------- Scroll reveal ---------- */
        [data-reveal] { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; }
        [data-reveal].revealed { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            [data-reveal] { opacity: 1; transform: none; }
        }
    </style>
    <style type="text/tailwindcss">
        .field { @apply w-full rounded-xl border border-slate-200 bg-white/80 px-3.5 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100; }
        .label { @apply mb-1.5 block text-sm font-semibold text-slate-700; }
        .btn { @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition duration-200 active:scale-[.97] disabled:pointer-events-none disabled:opacity-50; }
        .btn-primary { @apply btn bg-gradient-to-r from-indigo-600 via-violet-600 to-fuchsia-600 bg-[length:200%_auto] text-white shadow-lg shadow-violet-500/25 hover:-translate-y-0.5 hover:bg-right hover:shadow-xl hover:shadow-violet-500/30; }
        .btn-secondary { @apply btn border border-slate-200 bg-white/80 text-slate-700 shadow-sm backdrop-blur hover:-translate-y-0.5 hover:border-violet-300 hover:text-violet-700 hover:shadow-md; }
        .btn-danger { @apply btn border border-rose-200 bg-white/80 text-rose-700 hover:-translate-y-0.5 hover:bg-rose-50; }
        .card { @apply rounded-2xl border border-white/70 bg-white/75 p-5 shadow-[0_8px_30px_rgba(15,23,42,0.06)] backdrop-blur-xl; }
        .badge { @apply inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold; }
        .chip { @apply inline-flex cursor-pointer items-center gap-1 rounded-full border border-violet-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-violet-700 transition hover:-translate-y-0.5 hover:border-violet-400 hover:bg-violet-50 hover:shadow; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen overflow-x-hidden text-slate-900 antialiased">
<div class="aurora" aria-hidden="true">
    <div class="blob left-[-10%] top-[-10%] h-[38rem] w-[38rem] bg-indigo-300"></div>
    <div class="blob right-[-12%] top-[10%] h-[32rem] w-[32rem] bg-fuchsia-300" style="animation-delay:-6s"></div>
    <div class="blob bottom-[-15%] left-[30%] h-[30rem] w-[30rem] bg-cyan-200" style="animation-delay:-12s"></div>
</div>

<header class="sticky top-0 z-40 border-b border-white/60 bg-white/60 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
        <a href="{{ route('home') }}" class="group flex items-center gap-2.5 font-display text-lg font-bold text-slate-900">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 text-white shadow-lg shadow-violet-500/30 transition group-hover:rotate-12 group-hover:scale-110">✦</span>
            <span class="hidden sm:inline">AI Builds My Website</span>
        </a>
        <nav class="flex items-center gap-1.5 whitespace-nowrap text-sm font-semibold">
            <a href="{{ route('dashboard') }}" class="rounded-xl px-3 py-2 transition {{ request()->routeIs('dashboard') ? 'bg-white text-violet-700 shadow-sm' : 'text-slate-600 hover:bg-white/70 hover:text-violet-700' }}">My websites</a>
            <a href="{{ route('home') }}" class="btn-primary !py-2"><span>+ New<span class="hidden sm:inline"> website</span></span></a>
        </nav>
    </div>
</header>

<main class="mx-auto @yield('main-width', 'max-w-7xl') px-4 py-8">
    @if (session('status'))
        <div data-toast class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm text-emerald-800 shadow-sm backdrop-blur"><span class="text-lg">✓</span>{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-800 shadow-sm backdrop-blur"><span class="text-lg">!</span>{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm text-rose-800 shadow-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>

{{-- Busy overlay for long AI calls (any form with data-busy) --}}
<div id="busy" class="fixed inset-0 z-50 hidden place-items-center bg-slate-950/60 backdrop-blur-md">
    <div class="glow-card is-active w-[22rem] max-w-[90vw] rounded-3xl bg-white p-8 text-center shadow-2xl">
        <div class="relative mx-auto mb-5 h-16 w-16">
            <div class="absolute inset-0 animate-ping rounded-full bg-violet-400/40"></div>
            <div class="relative grid h-16 w-16 place-items-center rounded-full bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 text-2xl text-white shadow-lg">✦</div>
        </div>
        <p class="font-display text-lg font-bold" id="busy-title">Working…</p>
        <p class="mt-2 h-5 text-sm text-slate-500 transition-opacity" id="busy-step">Reading your sources…</p>
        <div class="mt-5 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-1/3 animate-[loading_1.4s_ease-in-out_infinite] rounded-full bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500"></div></div>
    </div>
</div>
<style>@keyframes loading { 0% { transform: translateX(-100%); } 100% { transform: translateX(300%); } }</style>

<script>
    // Busy overlay with rotating step messages.
    const steps = ['Reading your files and links…', 'Checking every fact against its source…', 'Looking for conflicting details…', 'Writing your website copy…', 'Adding the finishing touches…'];
    document.querySelectorAll('form[data-busy]').forEach(f => f.addEventListener('submit', () => {
        document.getElementById('busy-title').textContent = f.dataset.busy || 'Working…';
        const b = document.getElementById('busy'); b.classList.remove('hidden'); b.classList.add('grid');
        let i = 0; const el = document.getElementById('busy-step'); el.textContent = steps[0];
        setInterval(() => { el.style.opacity = 0; setTimeout(() => { el.textContent = steps[++i % steps.length]; el.style.opacity = 1; }, 250); }, 2600);
    }));

    // 3D tilt + spotlight position for cards.
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.addEventListener('pointermove', e => {
        const card = e.target.closest?.('.glow-card, [data-tilt]');
        if (!card) return;
        const r = card.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
        card.style.setProperty('--mx', x + 'px'); card.style.setProperty('--my', y + 'px');
        if (card.hasAttribute('data-tilt') && !reduce) {
            const max = +card.dataset.tilt || 7;
            card.style.transform = `perspective(900px) rotateX(${((y / r.height) - .5) * -max}deg) rotateY(${((x / r.width) - .5) * max}deg) translateY(-4px)`;
        }
    });
    document.addEventListener('pointerout', e => {
        const card = e.target.closest?.('[data-tilt]');
        if (card && !card.contains(e.relatedTarget)) card.style.transform = '';
    });

    // Tap to flip on touch screens.
    document.querySelectorAll('.flip').forEach(c => c.addEventListener('click', () => c.classList.toggle('flipped')));

    // Reveal on scroll.
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('revealed'); io.unobserve(e.target); } }), { threshold: .12 });
    document.querySelectorAll('[data-reveal]').forEach((el, i) => { el.style.transitionDelay = (el.dataset.reveal || 0) + 'ms'; io.observe(el); });
</script>
@stack('scripts')
</body>
</html>
