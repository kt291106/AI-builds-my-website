@php
    $map = [
        'published' => ['Published', 'bg-emerald-100 text-emerald-800'],
        'generated' => ['Draft ready', 'bg-indigo-100 text-indigo-800'],
        'needs_input' => ['Needs your answers', 'bg-amber-100 text-amber-800'],
        'ai_failed' => ['AI unavailable', 'bg-rose-100 text-rose-800'],
        'draft' => ['Not built', 'bg-slate-100 text-slate-700'],
    ];
    [$text, $cls] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-700'];
@endphp
<span class="badge {{ $cls }}">{{ $text }}</span>
