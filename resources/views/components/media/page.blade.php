@props(['items', 'canViewMedia', 'canSeeNote', 'canAdministrate', 'filters' => null])

@php
    $tabs = [
        'media.index' => 'Finished',
        'media.in-progress' => 'In progress',
        'media.backlog' => 'Backlog',
        'media.abandoned' => 'Abandoned',
    ];
@endphp

<x-layout.app>
    <x-type.page-title>Media Log</x-type.page-title>

    <nav role="tablist" aria-label="Media lists" class="tabs tabs-border mt-4 flex-nowrap overflow-x-auto">
        @foreach ($tabs as $route => $label)
            <a
                role="tab"
                href="{{ route($route) }}"
                @class(['tab whitespace-nowrap', 'tab-active' => request()->routeIs($route)])
                @if (request()->routeIs($route)) aria-current="page" aria-selected="true" @endif
            >
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($filters)
        <form class="m-2 flex flex-row flex-wrap items-center gap-2" method="GET">{{ $filters }}</form>
    @endif

    <x-media.item-list
        :items="$items"
        :can-view-media="$canViewMedia"
        :can-see-note="$canSeeNote"
        :can-administrate="$canAdministrate"
    />
</x-layout.app>
