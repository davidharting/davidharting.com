@use("App\Enum\MediaTypeName")

@props(['type'])

<select
    name="type"
    aria-label="Filter by type"
    class="select select-sm select-ghost max-w-32"
    onchange="this.form.submit()"
>
    <option value="">All Types</option>
    @foreach (MediaTypeName::cases() as $mediaType)
        <option value="{{ $mediaType->value }}" @selected($type === $mediaType)>{{ $mediaType->displayName() }}</option>
    @endforeach
</select>
