<x-media.page
    :items="$items"
    :can-view-media="$canViewMedia"
    :can-see-note="$canSeeNote"
    :can-administrate="$canAdministrate"
>
    <x-slot:filters>
        <x-media.type-select :type="$type" />
        <label class="label gap-2 text-sm">
            <input
                type="checkbox"
                name="shortlisted"
                value="1"
                class="toggle toggle-sm"
                @checked($shortlistedOnly)
                onchange="this.form.submit()"
            />
            Shortlist
        </label>
    </x-slot:filters>
</x-media.page>
