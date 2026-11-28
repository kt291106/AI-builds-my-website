{{-- BOLD: big photography and strong type for shops, salons, studios, fitness. --}}
<header class="absolute inset-x-0 top-0 z-20">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6 text-white">
        <a href="#top" class="font-head text-xl font-extrabold uppercase tracking-tight">{{ $site->business_name }}</a>
        <div class="hidden gap-8 text-sm font-semibold uppercase tracking-wider md:flex">
            @if ($show('services') && $services)<a href="#services" class="hover:opacity-70">{{ $servicesHeading }}</a>@endif
            @if ($show('gallery') && $gallery->isNotEmpty())<a href="#gallery" class="hover:opacity-70">Photos</a>@endif
            @if ($show('contact'))<a href="#contact" class="hover:opacity-70">Contact</a>@endif
        </div>
    </nav>
</header>

<section id="top" class="relative flex min-h-[88vh] items-end overflow-hidden bg-d text-white">
    @if ($heroImg)
        <img src="{{ $imgUrl($heroImg) }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/30"></div>
    @else
        <div class="absolute -right-32 -top-32 h-[32rem] w-[32rem] rounded-full bg-p opacity-60 blur-3xl"></div>
    @endif
    <div class="relative mx-auto w-full max-w-7xl px-6 pb-20 pt-40">
        @if ($site->city)<p class="mb-4 inline-block bg-p px-3 py-1 text-xs font-bold uppercase tracking-[0.2em]">{{ $site->city }}</p>@endif
        <h1 class="max-w-5xl text-5xl font-extrabold uppercase leading-[0.95] tracking-tight sm:text-7xl lg:text-8xl">{{ $c['hero']['headline'] ?? $site->business_name }}</h1>
        @if (!empty($c['hero']['subheadline']))<p class="mt-6 max-w-xl text-lg text-white/85">{{ $c['hero']['subheadline'] }}</p>@endif
        <div class="mt-10 flex flex-wrap gap-3">
            <a href="#contact" class="bg-p px-8 py-4 text-sm font-bold uppercase tracking-wider text-white hover:opacity-90">{{ $cta }}</a>
            @if ($phones)<a href="{{ $tel($phones[0]) }}" class="border-2 border-white px-8 py-4 text-sm font-bold uppercase tracking-wider hover:bg-white hover:text-black">Call {{ $phones[0] }}</a>@endif
        </div>
    </div>
</section>

@if ($show('about') && !empty($c['about']['body']))
<section id="about" class="mx-auto grid max-w-7xl gap-12 px-6 py-24 lg:grid-cols-5">
    <h2 class="text-4xl font-extrabold uppercase leading-none text-d sm:text-5xl lg:col-span-2">{{ $aboutHeading }}</h2>
    <p class="whitespace-pre-line text-xl leading-relaxed text-slate-700 lg:col-span-3">{{ $c['about']['body'] }}</p>
</section>
@endif

@if ($show('services') && $services)
<section id="services" class="bg-white py-24">
    <div class="mx-auto max-w-7xl px-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b-4 border-p pb-6">
            <h2 class="text-4xl font-extrabold uppercase text-d sm:text-5xl">{{ $servicesHeading }}</h2>
            @if (!empty($c['services']['intro']))<p class="max-w-md text-slate-600">{{ $c['services']['intro'] }}</p>@endif
        </div>
        <ol class="divide-y divide-slate-200">
            @foreach ($services as $i => $s)
                <li class="spot group grid gap-4 px-2 py-8 transition-all duration-300 hover:px-6 sm:grid-cols-12 sm:items-baseline">
                    <span class="font-head text-4xl font-extrabold text-p sm:col-span-1">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="text-2xl font-bold text-d sm:col-span-4">{{ $s['name'] }}</h3>
                    <p class="text-slate-600 sm:col-span-5">{{ $s['description'] ?? '' }}</p>
                    <span class="text-xl font-bold text-d sm:col-span-2 sm:text-right">{{ $s['price'] ?? '' }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

@if ($show('highlights') && $highlights)
<section class="bg-p py-16 text-white">
    <div class="mx-auto flex max-w-7xl flex-wrap justify-center gap-x-12 gap-y-6 px-6 text-center">
        @foreach ($highlights as $h)<p class="border-l-2 border-white/40 pl-4 text-lg font-bold uppercase tracking-wide">{{ $h }}</p>@endforeach
    </div>
</section>
@endif

@if ($show('gallery') && $gallery->isNotEmpty())
<section id="gallery" class="py-24">
    <h2 class="mx-auto max-w-7xl px-6 text-4xl font-extrabold uppercase text-d sm:text-5xl">{{ $c['gallery']['heading'] ?? 'Gallery' }}</h2>
    <div class="mt-10 columns-2 gap-2 px-2 md:columns-3 lg:columns-4">
        @foreach ($gallery as $id)<img src="{{ $imgUrl($id) }}" alt="{{ $site->business_name }} photo" loading="lazy" class="mb-2 w-full break-inside-avoid object-cover">@endforeach
    </div>
</section>
@endif

@if ($show('contact'))
<section id="contact" class="bg-d py-24 text-white">
    <div class="mx-auto grid max-w-7xl gap-12 px-6 lg:grid-cols-2">
        <div>
            <h2 class="text-4xl font-extrabold uppercase sm:text-5xl">{{ $contactHeading }}</h2>
            @if (!empty($contact['blurb']))<p class="mt-4 text-white/75">{{ $contact['blurb'] }}</p>@endif
            <div class="mt-10">@include('site._details', ['dark' => true])</div>
        </div>
        @include('site._map', ['class' => 'lg:h-full rounded-none'])
    </div>
</section>
@endif
