{{-- One editable section: title, hide toggle, fact-guard warnings, regenerate control. --}}
@props(['site', 'name', 'title', 'regeneratable' => [], 'hideable' => true])
@php
    $warn = $site->warnings[$name] ?? [];
    $hidden = in_array($name, $site->content['hidden'] ?? [], true);
@endphp
<section id="section-{{ $name }}" class="glow-card card scroll-mt-24" data-reveal>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-display text-2xl font-semibold">{{ $title }}</h2>
        @if ($hideable)
            <label class="flex items-center gap-2 text-xs text-stone-500">
                <input type="checkbox" name="content[hidden][{{ $name }}]" value="1" @checked($hidden)> Hide on site
            </label>
        @endif
    </div>

    @if ($warn)
        <div class="mt-3 rounded-lg border border-gold/40 bg-gold-soft/50 p-3 text-sm text-gold-dark">
            <p class="font-semibold">Please check — this may not be backed by your sources:</p>
            <ul class="mt-1 list-disc pl-5">@foreach ($warn as $w)<li>This section {{ $w }}</li>@endforeach</ul>
            <label class="mt-2 flex items-center gap-2 text-xs">
                <input type="checkbox" name="content[ack][{{ $name }}]" value="1"> I've checked this — it's true
            </label>
        </div>
    @endif

    <div class="mt-4 space-y-3">{{ $slot }}</div>

    @if (in_array($name, $regeneratable, true))
        <div class="mt-4 flex flex-col gap-2 border-t border-stone-100 pt-4 sm:flex-row">
            <input form="regen-{{ $name }}" name="instruction" class="field" maxlength="300" placeholder="Optional: “shorter”, “more friendly”, “formal tone”…">
            <button form="regen-{{ $name }}" class="btn-secondary shrink-0">Regenerate section</button>
        </div>
    @endif
</section>
