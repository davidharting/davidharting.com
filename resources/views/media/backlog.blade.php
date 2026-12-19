<x-media.page
    :items="$items"
    :can-view-media="$canViewMedia"
    :can-see-note="$canSeeNote"
    :can-administrate="$canAdministrate"
    :empty="$shortlistedOnly ? 'Nothing shortlisted yet.' : 'No items'"
    shortlistable
>
    <x-slot:filters>
        <x-media.type-select :type="$type" />
        <label class="label tap-target gap-2 text-sm">
            <input
                type="checkbox"
                name="shortlisted"
                value="1"
                class="toggle"
                @checked($shortlistedOnly)
                onchange="this.form.submit()"
            />
            Shortlisted only
        </label>
    </x-slot:filters>
</x-media.page>
