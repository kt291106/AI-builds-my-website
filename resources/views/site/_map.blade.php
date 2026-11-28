@if (($contact['show_map'] ?? false) && !empty($contact['address']))
    <iframe class="h-80 w-full rounded-2xl border-0 shadow-sm {{ $class ?? '' }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://www.google.com/maps?q={{ urlencode($site->business_name.', '.$contact['address']) }}&output=embed" title="Map"></iframe>
@endif
