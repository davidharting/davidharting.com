@use("App\Enum\MediaTypeName")

@props(['items', 'canViewMedia', 'canSeeNote', 'canAdministrate', 'empty' => 'No items', 'shortlistable' => false])

@php
    $iconMap = [
        MediaTypeName::Book->value => '📕',
        MediaTypeName::Movie->value => '🍿',
        MediaTypeName::Album->value => '📀',
        MediaTypeName::TvShow->value => '📺',
        MediaTypeName::VideoGame->value => '🎮',
    ];
@endphp

<div class="my-6">
    @if ($items->isEmpty())
        {{ $empty }}
    @else
        <ul class="space-y-4">
            @foreach ($items as $item)
                <li>
                    <div class="text-base-content/60 text-sm">{{ $item->formatted_date }}</div>
                    <div>
                        <span> {{ $iconMap[$item->type] ?? "" }} </span>
                        @if ($canViewMedia)
                            <a href="{{ route("media.show", $item->id) }}" class="link link-hover">
                                {{ $item->title }}
                            </a>
                        @else
                            <span>{{ $item->title }}</span>
                        @endif
                    </div>
                    <div class="text-sm">{{ $item->creator }}</div>
                    @if ($canSeeNote)
                        @if ($item->note)
                            <div class="text-base-content/60 text-xs">{{ trim($item->note) }}</div>
                        @endif

                        @if (isset($item->finished_comment) && $item->finished_comment)
                            <div class="text-base-content/60 text-xs">{{ trim($item->finished_comment) }}</div>
                        @endif
                    @endif

                    @if ($canAdministrate)
                        <div class="flex items-center gap-2">
                            <a
                                class="link link-neutral text-base-content/60 text-xs"
                                href="{{ route("filament.admin.resources.media.edit", $item->id) }}"
                            >
                                Edit
                            </a>
                            @if ($shortlistable)
                                <x-media.shortlist-button :item="$item" />
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
