{{-- Contact details. Missing facts are shown as "not provided" — never filled in. $dark = on dark background. --}}
@php
    $label = ($dark ?? false) ? 'text-white/60' : 'text-p';
    $value = ($dark ?? false) ? 'text-white' : 'text-d';
    $muted = ($dark ?? false) ? 'text-white/50' : 'text-slate-400';
@endphp
<dl class="space-y-5">
    <div>
        <dt class="text-xs font-semibold uppercase tracking-wider {{ $label }}">Phone</dt>
        @forelse ($phones as $p)
            <dd><a class="text-lg font-semibold {{ $value }} hover:underline" href="{{ $tel($p) }}">{{ $p }}</a></dd>
        @empty
            @if ($showMissing)<dd class="italic {{ $muted }}">Phone number not provided.</dd>@endif
        @endforelse
    </div>
    @foreach ($emails as $e)
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wider {{ $label }}">Email</dt>
            <dd><a class="text-lg font-semibold {{ $value }} hover:underline" href="mailto:{{ $e }}">{{ $e }}</a></dd>
        </div>
    @endforeach
    <div>
        <dt class="text-xs font-semibold uppercase tracking-wider {{ $label }}">Address</dt>
        @if (!empty($contact['address']))
            <dd class="whitespace-pre-line {{ $value }}">{{ $contact['address'] }}</dd>
        @elseif ($showMissing)
            <dd class="italic {{ $muted }}">Address not provided.</dd>
        @endif
    </div>
    <div>
        <dt class="text-xs font-semibold uppercase tracking-wider {{ $label }}">Opening hours</dt>
        @if (!empty($contact['hours']))
            <dd class="whitespace-pre-line {{ $value }}">{{ $contact['hours'] }}</dd>
        @elseif ($showMissing)
            <dd class="italic {{ $muted }}">Business hours not provided.</dd>
        @endif
    </div>
</dl>

@if ($social->isNotEmpty() || $website)
    <div class="mt-8 flex flex-wrap gap-2">
        @if ($website)
            <a href="{{ $website }}" target="_blank" rel="noopener nofollow" class="rounded-full border px-4 py-1.5 text-sm font-medium {{ ($dark ?? false) ? 'border-white/40 text-white hover:bg-white/10' : 'border-p text-d hover:bg-white' }}">Website</a>
        @endif
        @foreach ($social as $s)
            <a href="{{ $s['url'] }}" target="_blank" rel="noopener nofollow" class="rounded-full border px-4 py-1.5 text-sm font-medium {{ ($dark ?? false) ? 'border-white/40 text-white hover:bg-white/10' : 'border-p text-d hover:bg-white' }}">{{ $s['name'] }}</a>
        @endforeach
    </div>
@endif
