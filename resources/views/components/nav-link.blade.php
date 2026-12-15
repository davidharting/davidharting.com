@props([
    'href',
    'active' => null,
])

@php
    // Exact URL match is intentional - we want child pages (e.g. /notes/123)
    // to NOT highlight the parent nav item, making it clear users can click
    // the nav to return to the index page.
    $isActive = $active ?? request()->url() === $href;
@endphp

<a
    href="{{ $href }}"
    @if ($isActive) aria-current="page" @endif
    class="btn btn-ghost btn-sm tap-target {{ $isActive ? "text-primary" : "" }}"
>
    {{ $slot }}
    @if ($isActive)
        <span class="bg-primary absolute right-2 bottom-0 left-2 h-0.5 rounded"></span>
    @endif
</a>
