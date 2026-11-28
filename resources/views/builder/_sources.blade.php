@php
    $statusCls = [
        'ok' => 'bg-[#E7EFE7] text-[#2F4A32]', 'blocked' => 'bg-gold-soft text-gold-dark',
        'failed' => 'bg-[#F4E4E1] text-[#7A2E2E]', 'excluded' => 'bg-stone-100 text-stone-500', 'pending' => 'bg-stone-100 text-stone-600',
    ];
    $statusText = ['ok' => 'Read', 'blocked' => 'Blocked', 'failed' => 'Failed', 'excluded' => 'Not used', 'pending' => 'Pending'];
@endphp
<div class="card">
    <p class="eyebrow">Audit trail</p><h2 class="mt-1 font-display text-2xl font-semibold">Sources</h2>
    <p class="mt-1 text-xs text-stone-500">Everything we looked at, and what happened.</p>
    <ul class="mt-3 space-y-3 text-sm">
        @foreach ($site->sources as $src)
            <li class="rounded-lg border border-stone-100 p-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate font-medium" title="{{ $src->displayName() }}">{{ $src->displayName() }}</p>
                        <p class="text-xs text-stone-500">{{ ucfirst($src->type) }}@if ($src->platform) · {{ ucfirst($src->platform) }}@endif</p>
                    </div>
                    <span class="badge shrink-0 {{ $statusCls[$src->status] ?? '' }}">{{ $statusText[$src->status] ?? $src->status }}</span>
                </div>
                @if ($src->error)
                    <p class="mt-2 text-xs text-stone-600">{{ $src->error }}</p>
                @endif
                @if ($src->type === 'search' && !empty($src->meta['web_sources']))
                    <details class="mt-2 text-xs text-stone-500">
                        <summary class="cursor-pointer">Web pages used</summary>
                        <ul class="mt-1 list-disc pl-4">
                            @foreach ($src->meta['web_sources'] as $w)
                                <li><a class="hover:underline" href="{{ $w['uri'] }}" target="_blank" rel="noopener nofollow">{{ $w['title'] ?: $w['uri'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                @if ($src->injection_flags)
                    <div class="mt-2 rounded-md bg-[#F4E4E1] p-2 text-xs text-[#7A2E2E]">
                        <p class="font-semibold">Hidden instructions found — ignored</p>
                        <ul class="mt-1 list-disc pl-4">
                            @foreach (array_slice($src->injection_flags, 0, 3) as $flag)
                                <li>“{{ \Illuminate\Support\Str::limit($flag, 140) }}”</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
