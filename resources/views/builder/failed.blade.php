@extends('layouts.app')
@section('title', 'AI unavailable — '.$site->business_name)

@section('content')
<div class="grid gap-8 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="card border-l-2 !border-l-gold">
            <p class="eyebrow">Paused</p><h1 class="mt-1 font-display text-2xl font-semibold text-ink">We couldn't finish building {{ $site->business_name }} yet</h1>
            <p class="mt-2 text-ink-2">{{ $site->last_error ?: 'Something went wrong while building.' }}</p>
            <p class="mt-2 text-sm text-muted">Don't worry — everything you gave us is saved. You can:</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <form method="POST" action="{{ route('builder.retry', $site) }}" class="glow-card card" data-busy="Trying again…">
                @csrf
                <h2 class="font-display text-xl font-semibold">Try again</h2>
                <p class="mt-1 text-sm text-stone-600">Picks up exactly where it stopped.</p>
                <button class="btn-primary mt-4 w-full">Retry with AI</button>
            </form>
            <form method="POST" action="{{ route('builder.fallback', $site) }}" class="glow-card card" data-busy="Building a basic site…">
                @csrf
                <h2 class="font-display text-xl font-semibold">Build a basic site now</h2>
                <p class="mt-1 text-sm text-stone-600">No AI: uses your name, notes, photos and contact details we could read. Edit it, and regenerate with AI later.</p>
                <button class="btn-secondary mt-4 w-full">Build without AI</button>
            </form>
        </div>
    </div>
    <aside>@include('builder._sources')</aside>
</div>
@endsection
