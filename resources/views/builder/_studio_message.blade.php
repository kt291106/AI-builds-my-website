{{-- One past change request, rendered as a user bubble + assistant reply. --}}
<div class="flex justify-end">
    <div class="max-w-[85%] rounded-2xl rounded-tr-sm bg-gradient-to-br from-indigo-600 to-violet-600 px-4 py-2.5 text-sm text-white shadow">{{ $h->instruction }}</div>
</div>
<div class="flex gap-3">
    <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-fuchsia-600 text-sm text-white">✦</div>
    <div class="space-y-2 rounded-2xl rounded-tl-sm bg-slate-100/80 px-4 py-3 text-sm text-slate-700">
        @if ($h->status === 'failed')
            <p class="text-rose-700">{{ $h->error ?: 'Nothing changed.' }}</p>
        @else
            <p>{{ $h->summary }}</p>
            <p class="text-xs font-semibold {{ $h->status === 'undone' ? 'text-slate-400 line-through' : 'text-emerald-600' }}">
                ✓ {{ count($h->operations ?? []) }} change{{ count($h->operations ?? []) === 1 ? '' : 's' }} applied
            </p>
            @if ($h->status === 'undone')<p class="text-xs text-slate-500">↶ Undone</p>@endif
        @endif
        @if ($h->rejected)
            <div class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800"><b>Skipped to protect your facts:</b>
                <ul class="list-disc pl-4">@foreach ($h->rejected as $r)<li>{{ $r['reason'] }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($h->needs_info)<div class="rounded-lg bg-sky-50 p-2 text-xs text-sky-800"><b>I need from you:</b> {{ $h->needs_info }}</div>@endif
    </div>
</div>
