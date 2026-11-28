{{-- MENU: warm, cosy layout with a menu-style price list for bakeries, restaurants, cafés. --}}
<header class="border-b border-s bg-page">
    <nav class="mx-auto flex max-w-5xl items-center justify-between px-5 py-5">
        <a href="#top" class="font-head text-2xl font-extrabold italic text-d">{{ $site->business_name }}</a>
        <div class="flex items-center gap-5 text-sm font-medium text-slate-600">
            @if ($show('services') && $services)<a href="#menu" class="hidden hover:text-p sm:inline">Menu</a>@endif
            @if ($show('contact'))<a href="#contact" class="hidden hover:text-p sm:inline">Visit us</a>@endif
            @if ($phones)<a href="{{ $tel($phones[0]) }}" class="rounded-full border-2 border-p px-4 py-1.5 font-semibold text-d hover:bg-s">Call to order</a>@endif
        </div>
    </nav>
</header>

<section id="top" class="mx-auto grid max-w-5xl items-center gap-10 px-5 py-16 {{ $heroImg ? 'md:grid-cols-2' : 'text-center' }}">
    <div>
        @if ($site->city)<p class="text-sm font-semibold uppercase tracking-[0.3em] text-p">— {{ $site->city }} —</p>@endif
        <h1 class="mt-4 text-4xl font-extrabold leading-tight text-d sm:text-5xl">{{ $c['hero']['headline'] ?? $site->business_name }}</h1>
        @if (!empty($c['hero']['subheadline']))<p class="mt-5 text-lg leading-relaxed text-slate-600">{{ $c['hero']['subheadline'] }}</p>@endif
        <a href="{{ $services && $show('services') ? '#menu' : '#contact' }}" class="mt-8 inline-block rounded-full bg-p px-7 py-3 font-semibold text-white shadow hover:opacity-90">{{ $cta }}</a>
    </div>
    @if ($heroImg)
        <div class="relative">
            <div class="absolute -inset-3 -rotate-2 rounded-[2rem] bg-s"></div>
            <img src="{{ $imgUrl($heroImg) }}" alt="" class="relative aspect-[4/5] w-full rounded-[2rem] object-cover shadow-xl">
        </div>
    @endif
</section>

@if ($show('about') && !empty($c['about']['body']))
<section id="about" class="bg-s py-16">
    <div class="mx-auto max-w-3xl px-5 text-center">
        <h2 class="text-3xl font-extrabold italic text-d">{{ $aboutHeading }}</h2>
        <p class="mt-5 whitespace-pre-line text-lg leading-relaxed text-slate-700">{{ $c['about']['body'] }}</p>
    </div>
</section>
@endif

@if ($show('services') && $services)
<section id="menu" class="mx-auto max-w-3xl px-5 py-20">
    <div class="text-center">
        <h2 class="text-4xl font-extrabold text-d">{{ $servicesHeading }}</h2>
        @if (!empty($c['services']['intro']))<p class="mt-3 text-slate-600">{{ $c['services']['intro'] }}</p>@endif
        <div class="mx-auto mt-5 h-px w-16 bg-p"></div>
    </div>
    <ul class="mt-10 space-y-6">
        @foreach ($services as $s)
            <li class="menu-row">
                <div class="flex items-baseline gap-3">
                    <h3 class="font-head text-lg font-bold text-d">{{ $s['name'] }}</h3>
                    <span class="flex-1 border-b-2 border-dotted border-slate-300"></span>
                    <span class="font-semibold text-d">{{ ($s['price'] ?? '') ?: '' }}</span>
                </div>
                @if (!empty($s['description']))<p class="mt-1 text-sm text-slate-500">{{ $s['description'] }}</p>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif

@if ($show('highlights') && $highlights)
<section class="border-y border-s bg-white py-12">
    <ul class="mx-auto grid max-w-5xl gap-6 px-5 text-center sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($highlights as $h)<li class="text-slate-700"><span class="mx-auto mb-4 block h-px w-10 bg-p"></span>{{ $h }}</li>@endforeach
    </ul>
</section>
@endif

@if ($show('gallery') && $gallery->isNotEmpty())
<section id="gallery" class="mx-auto max-w-5xl px-5 py-20">
    <h2 class="text-center text-3xl font-extrabold italic text-d">{{ $c['gallery']['heading'] ?? 'Gallery' }}</h2>
    <div class="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3">
        @foreach ($gallery as $i => $id)
            <img src="{{ $imgUrl($id) }}" alt="{{ $site->business_name }} photo" loading="lazy" class="aspect-square w-full rounded-2xl object-cover shadow-md {{ $i % 2 ? 'rotate-1' : '-rotate-1' }}">
        @endforeach
    </div>
</section>
@endif

@if ($show('contact'))
<section id="contact" class="bg-s py-20">
    <div class="mx-auto max-w-5xl px-5">
        <div class="grid gap-8 rounded-3xl bg-white p-8 shadow-sm md:grid-cols-2 md:p-12">
            <div>
                <h2 class="text-3xl font-extrabold italic text-d">{{ $contactHeading }}</h2>
                @if (!empty($contact['blurb']))<p class="mt-3 text-slate-600">{{ $contact['blurb'] }}</p>@endif
                <div class="mt-8">@include('site._details')</div>
            </div>
            @include('site._map', ['class' => 'md:h-full'])
        </div>
    </div>
</section>
@endif
