@props(['items', 'canViewMedia', 'canSeeNote', 'canAdministrate', 'filters' => null, 'empty' => 'No items', 'shortlistable' => false])

@php
    $type = request()->query('type');
    $carriedFilters = is_string($type) && $type !== '' ? ['type' => $type] : [];
@endphp

<x-layout.app>
    <x-type.page-title>Media Log</x-type.page-title>

    <nav aria-label="Media lists" class="tabs tabs-border mt-4 flex-wrap [--tab-height:2.75rem]">
        @foreach (App\Http\Controllers\MediaListController::PAGES as $route => $label)
            <a
                href="{{ route($route, $carriedFilters) }}"
                @class(['tab', 'tab-active' => request()->routeIs($route), 'text-base-content/70' => ! request()->routeIs($route)])
                @if (request()->routeIs($route)) aria-current="page" @endif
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
        :empty="$empty"
        :shortlistable="$shortlistable"
    />
</x-layout.app>
