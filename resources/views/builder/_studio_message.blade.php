{{-- One past change request: the owner's message and the assistant's reply. --}}
<div class="flex justify-end">
    <div class="max-w-[85%] rounded-md bg-ink px-4 py-2.5 text-sm text-ivory">{{ $h->instruction }}</div>
</div>
<div class="max-w-[90%] space-y-2 border-l-2 border-gold bg-ivory px-4 py-3 text-sm text-ink-2">
    @if ($h->status === 'failed')
        <p class="text-[#7A2E2E]">{{ $h->error ?: 'Nothing changed.' }}</p>
    @else
        <p class="text-ink {{ $h->status === 'undone' ? 'line-through opacity-60' : '' }}">{{ $h->summary }}</p>
        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] {{ $h->status === 'undone' ? 'text-muted' : 'text-[#3F6B4A]' }}">
            {{ count($h->operations ?? []) }} change{{ count($h->operations ?? []) === 1 ? '' : 's' }} {{ $h->status === 'undone' ? 'undone' : 'applied' }}
        </p>
    @endif
    @if ($h->rejected)
        <div class="border-t border-line pt-2 text-xs"><p class="font-semibold text-ink">Not applied, to protect your facts</p>
            <ul class="mt-1 list-disc pl-4">@foreach ($h->rejected as $r)<li>{{ $r['reason'] }}</li>@endforeach</ul>
        </div>
    @endif
    @if ($h->needs_info)<div class="border-t border-line pt-2 text-xs"><p class="font-semibold text-ink">I need from you</p><p>{{ $h->needs_info }}</p></div>@endif
</div>
