@props(['word', 'status', 'reviews'])

@php
    $fullDefinition = $word->renderFullDefinition();
@endphp

<header class="border-b border-base-300 pb-4">
    <h1 class="text-4xl font-bold wrap-anywhere sm:text-5xl">{{ $word->word }}</h1>
    <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-base-content/70">
        <x-words.status-badge :status="$status" />
        <span>Added {{ $word->created_at->format("j F Y") }}</span>
    </p>
</header>

<p class="mt-6 text-lg">{{ $word->short_definition }}</p>

@if ($fullDefinition)
    <section aria-labelledby="full-entry" class="mt-8">
        <h2 id="full-entry" class="text-sm tracking-wide text-base-content/70 uppercase">Full entry</h2>
        <div class="prose mt-2 max-w-none">{!! $fullDefinition !!}</div>
    </section>
@endif

<div class="mt-8">
    <x-words.practice-history :reviews="$reviews" />
</div>

<p class="mt-10">
    <a href="{{ route("filament.admin.resources.words.edit", $word) }}" class="btn tap-target btn-outline btn-sm"
        >Edit</a>
</p>
