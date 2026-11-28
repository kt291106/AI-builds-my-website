@extends('layouts.app')
@section('title', 'A few questions — '.$site->business_name)

@section('content')
<div class="grid gap-8 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <p class="eyebrow">Before we write</p><h1 class="mt-2 font-display text-4xl font-semibold tracking-tight">A few questions about {{ $site->business_name }}</h1>
        <p class="mt-2 text-stone-600">We never guess facts on your website. Help us get these right — or skip any of them.</p>

        <form method="POST" action="{{ route('builder.answer', $site) }}" class="mt-6 space-y-4" data-busy="Writing your website…">
            @csrf
            @foreach ($questions as $q)
                <fieldset class="glow-card card" data-reveal="{{ $loop->index * 80 }}">
                    <legend class="sr-only">{{ $q->question }}</legend>
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium">{{ $q->question }}</p>
                        <span class="badge shrink-0 {{ ['business_match' => 'bg-[#E6E9EF] text-[#2C3A55]', 'conflict' => 'bg-gold-soft text-gold-dark', 'confirm' => 'bg-[#EDEAE4] text-ink-2', 'missing' => 'bg-stone-100 text-stone-700'][$q->kind] ?? '' }}">
                            {{ ['business_match' => 'Same name', 'conflict' => 'Sources disagree', 'confirm' => 'Please confirm', 'missing' => 'Missing'][$q->kind] ?? $q->kind }}
                        </span>
                    </div>

                    @if ($q->options)
                        <div class="mt-3 space-y-2">
                            @foreach ($q->options as $i => $opt)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-stone-200 p-3 hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-ivory">
                                    <input type="radio" class="mt-1" name="answers[{{ $q->id }}]" value="{{ $opt['value'] }}" @checked(old("answers.$q->id") === $opt['value'])>
                                    <span class="text-sm">{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($q->kind !== 'business_match')
                            <input class="field mt-3" name="custom[{{ $q->id }}]" placeholder="Or type the correct value…" maxlength="500">
                        @endif
                    @else
                        @if ($q->field === 'services')
                            <textarea class="field mt-3" name="custom[{{ $q->id }}]" rows="4" maxlength="1000"></textarea>
                        @else
                            <input class="field mt-3" name="custom[{{ $q->id }}]" maxlength="500">
                        @endif
                    @endif

                    <label class="mt-3 flex items-center gap-2 text-xs text-stone-500">
                        <input type="checkbox" name="skip[{{ $q->id }}]" value="1"> Skip — leave this off my website
                    </label>
                </fieldset>
            @endforeach

            <button class="btn-primary w-full py-3">Continue</button>
        </form>
    </div>
    <aside>@include('builder._sources')</aside>
</div>
@endsection
