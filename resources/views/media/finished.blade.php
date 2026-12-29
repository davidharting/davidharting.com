<x-media.page
    :items="$items"
    :can-view-media="$canViewMedia"
    :can-see-note="$canSeeNote"
    :can-administrate="$canAdministrate"
>
    <x-slot:filters>
        <select
            name="year"
            aria-label="Filter by year"
            class="select select-sm select-ghost max-w-32"
            onchange="this.form.submit()"
        >
            <option value="">All Years</option>
            @foreach ($years as $yearOption)
                <option value="{{ $yearOption }}" @selected($year === (int) $yearOption)>{{ $yearOption }}</option>
            @endforeach
        </select>

        <x-media.type-select :type="$type" />
    </x-slot:filters>
</x-media.page>
