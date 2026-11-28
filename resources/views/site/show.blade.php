<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $c['seo']['description'] ?? '' }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $c['seo']['description'] ?? '' }}">
    @if ($heroImg && ! $preview)<meta property="og:image" content="{{ $imgUrl($heroImg) }}">@endif
    @if ($preview)<meta name="robots" content="noindex">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $fontUrl }}&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <style>
        :root { --p: {{ $colors['primary'] }}; --d: {{ $colors['dark'] }}; --s: {{ $colors['soft'] }}; --bg: {{ $colors['bg'] }}; }
        body { font-family: {!! $bodyFont !!}, system-ui, sans-serif; background: var(--bg); color: #1e293b; }
        h1, h2, h3, .font-head { font-family: {!! $headFont !!}, system-ui, sans-serif; }
        .bg-p { background: var(--p); } .bg-d { background: var(--d); } .bg-s { background: var(--s); } .bg-page { background: var(--bg); }
        .text-p { color: var(--p); } .text-d { color: var(--d); } .border-p { border-color: var(--p); } .border-s { border-color: var(--s); }
        html { scroll-behavior: smooth; }

        /* Hover & motion */
        [data-tilt] { transform-style: preserve-3d; transition: transform .25s ease, box-shadow .25s ease; }
        [data-tilt]:hover { box-shadow: 0 25px 50px -12px color-mix(in srgb, var(--p) 35%, transparent); }
        .spot { position: relative; isolation: isolate; overflow: hidden; }
        .spot::after { content: ""; position: absolute; inset: 0; z-index: -1; pointer-events: none; opacity: 0; transition: opacity .3s;
            background: radial-gradient(300px circle at var(--mx,50%) var(--my,50%), color-mix(in srgb, var(--p) 16%, transparent), transparent 60%); }
        .spot:hover::after { opacity: 1; }
        #gallery img { transition: transform .7s cubic-bezier(.2,.8,.2,1), filter .4s, box-shadow .4s; }
        #gallery img:hover { transform: scale(1.04) rotate(0deg) !important; filter: saturate(1.15); box-shadow: 0 20px 40px -12px rgba(0,0,0,.35); }
        .menu-row { transition: background .25s, transform .25s; border-radius: .75rem; padding: .5rem .75rem; margin: 0 -.75rem; }
        .menu-row:hover { background: var(--s); transform: translateX(4px); }
        a.rounded-full, a[class*="bg-p"] { transition: transform .2s, box-shadow .2s, opacity .2s; }
        a.rounded-full:hover, a[class*="bg-p"]:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -8px color-mix(in srgb, var(--p) 60%, transparent); }
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s ease, transform .8s ease; }
        .reveal.in { opacity: 1; transform: none; }
        @keyframes heroIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
        #top h1, #top p, #top a { animation: heroIn .9s ease both; }
        #top p { animation-delay: .15s; } #top a { animation-delay: .3s; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } .reveal { opacity: 1; transform: none; } }
    </style>
    {{-- Structured data built only from verified contact facts. --}}
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $site->business_name,
        'telephone' => $phones[0] ?? null, 'email' => $emails[0] ?? null, 'address' => $contact['address'] ?? null,
        'openingHours' => $contact['hours'] ?? null,
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</head>
<body class="overflow-x-hidden antialiased">
@if ($preview)
    <div class="bg-[#141414] px-4 py-1.5 text-center text-[10px] font-semibold uppercase tracking-[0.18em] text-[#F6F3EE]">
        Preview · {{ ucfirst($template) }} template · {{ $site->status === 'published' ? 'this site is live' : 'not published yet' }}
    </div>
@endif

@include('site.templates.'.$template)

<footer class="bg-d py-8 text-center text-sm text-white/70">
    © {{ now()->year }} {{ $site->business_name }}@if ($site->city) · {{ $site->city }}@endif
    <span class="mx-2">·</span> Built with AI Builds My Website
</footer>
<script>
    // Scroll reveal for section headings, cards, menu rows and photos.
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .1 });
    document.querySelectorAll('section:not(#top) h2, section:not(#top) li, section:not(#top) [data-tilt], #gallery img, #about p, #contact dl').forEach((el, i) => {
        el.classList.add('reveal'); el.style.transitionDelay = (i % 6) * 70 + 'ms'; io.observe(el);
    });
    // Tilt + spotlight on cards.
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-tilt], .spot').forEach(c => {
        c.addEventListener('pointermove', e => {
            const r = c.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
            c.style.setProperty('--mx', x + 'px'); c.style.setProperty('--my', y + 'px');
            if (c.hasAttribute('data-tilt') && !reduce) c.style.transform = `perspective(800px) rotateX(${(y / r.height - .5) * -8}deg) rotateY(${(x / r.width - .5) * 8}deg) translateY(-4px)`;
        });
        c.addEventListener('pointerleave', () => c.style.transform = '');
    });
</script>
</body>
</html>
