{{-- CLASSIC: clean, trustworthy layout for services, clinics, offices. --}}
<header class="sticky top-0 z-20 border-b border-black/5 bg-white/90 backdrop-blur">
    <nav class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4">
        <a href="#top" class="font-head text-lg font-extrabold text-d">{{ $site->business_name }}</a>
        <div class="hidden gap-6 text-sm font-medium text-slate-600 md:flex">
            @if ($show('about') && !empty($c['about']['body']))<a href="#about" class="hover:text-p">About</a>@endif
            @if ($show('services') && $services)<a href="#services" class="hover:text-p">{{ $servicesHeading }}</a>@endif
            @if ($show('gallery') && $gallery->isNotEmpty())<a href="#gallery" class="hover:text-p">Photos</a>@endif
            @if ($show('contact'))<a href="#contact" class="hover:text-p">Contact</a>@endif
        </div>
        @if ($phones)<a href="{{ $tel($phones[0]) }}" class="rounded-full bg-p px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Call</a>@endif
    </nav>
</header>

<section id="top" class="relative overflow-hidden {{ $heroImg ? 'text-white' : 'bg-s' }}">
    @if ($heroImg)
        <img src="{{ $imgUrl($heroImg) }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/50 to-black/20"></div>
    @endif
    <div class="relative mx-auto max-w-6xl px-5 py-24 sm:py-32">
        @if ($site->city)<p class="mb-3 text-sm font-semibold uppercase tracking-widest {{ $heroImg ? 'text-white/80' : 'text-p' }}">{{ $site->city }}</p>@endif
        <h1 class="max-w-3xl text-4xl font-extrabold leading-tight sm:text-6xl {{ $heroImg ? '' : 'text-d' }}">{{ $c['hero']['headline'] ?? $site->business_name }}</h1>
        @if (!empty($c['hero']['subheadline']))<p class="mt-5 max-w-2xl text-lg {{ $heroImg ? 'text-white/90' : 'text-slate-600' }}">{{ $c['hero']['subheadline'] }}</p>@endif
        <a href="#contact" class="mt-8 inline-block rounded-full bg-p px-7 py-3 font-semibold text-white shadow-lg hover:opacity-90">{{ $cta }}</a>
    </div>
</section>

@if ($show('about') && !empty($c['about']['body']))
<section id="about" class="mx-auto max-w-4xl px-5 py-20 text-center">
    <h2 class="text-3xl font-extrabold text-d sm:text-4xl">{{ $aboutHeading }}</h2>
    <div class="mx-auto mt-3 h-1 w-16 rounded bg-p"></div>
    <p class="mt-6 whitespace-pre-line text-lg leading-relaxed text-slate-600">{{ $c['about']['body'] }}</p>
</section>
@endif

@if ($show('services') && $services)
<section id="services" class="bg-white py-20">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="text-center text-3xl font-extrabold text-d sm:text-4xl">{{ $servicesHeading }}</h2>
        @if (!empty($c['services']['intro']))<p class="mx-auto mt-4 max-w-2xl text-center text-slate-600">{{ $c['services']['intro'] }}</p>@endif
        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($services as $s)
                <div data-tilt class="spot rounded-2xl border border-slate-100 bg-page p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-lg font-bold text-d">{{ $s['name'] }}</h3>
                        @if (!empty($s['price']))<span class="shrink-0 rounded-full bg-s px-3 py-1 text-sm font-semibold text-d">{{ $s['price'] }}</span>@endif
                    </div>
                    @if (!empty($s['description']))<p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $s['description'] }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if ($show('highlights') && $highlights)
<section class="bg-d py-16 text-white">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="text-center text-3xl font-extrabold">{{ $c['highlights']['heading'] ?? 'Highlights' }}</h2>
        <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($highlights as $h)<li data-tilt class="flex gap-3 rounded-xl bg-white/10 p-5 transition hover:bg-white/20"><span class="text-xl">✓</span><span>{{ $h }}</span></li>@endforeach
        </ul>
    </div>
</section>
@endif

@if ($show('gallery') && $gallery->isNotEmpty())
<section id="gallery" class="mx-auto max-w-6xl px-5 py-20">
    <h2 class="text-center text-3xl font-extrabold text-d sm:text-4xl">{{ $c['gallery']['heading'] ?? 'Gallery' }}</h2>
    <div class="mt-10 grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($gallery as $id)<img src="{{ $imgUrl($id) }}" alt="{{ $site->business_name }} photo" loading="lazy" class="aspect-[4/3] w-full rounded-xl object-cover shadow-sm">@endforeach
    </div>
</section>
@endif

@if ($show('contact'))
<section id="contact" class="bg-s py-20">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 lg:grid-cols-2">
        <div>
            <h2 class="text-3xl font-extrabold text-d sm:text-4xl">{{ $contactHeading }}</h2>
            @if (!empty($contact['blurb']))<p class="mt-4 text-slate-600">{{ $contact['blurb'] }}</p>@endif
            <div class="mt-8">@include('site._details')</div>
        </div>
        @include('site._map', ['class' => 'lg:h-full'])
    </div>
</section>
@endif
