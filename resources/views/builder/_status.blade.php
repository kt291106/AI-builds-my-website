@php
    $map = [
        'published' => ['Published', 'bg-[#E7EFE7] text-[#2F4A32]'],
        'generated' => ['Draft ready', 'bg-ink text-ivory'],
        'needs_input' => ['Needs your answers', 'bg-gold-soft text-gold-dark'],
        'ai_failed' => ['AI unavailable', 'bg-[#F4E4E1] text-[#7A2E2E]'],
        'draft' => ['Not built', 'bg-stone-100 text-stone-700'],
    ];
    [$text, $cls] = $map[$status] ?? [$status, 'bg-stone-100 text-stone-700'];
@endphp
<span class="badge {{ $cls }}">{{ $text }}</span>
