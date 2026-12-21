<x-media.page
    :items="$items"
    :can-view-media="$canViewMedia"
    :can-see-note="$canSeeNote"
    :can-administrate="$canAdministrate"
>
    <x-slot:filters>
        <x-media.type-select :type="$type" />
    </x-slot:filters>
</x-media.page>
