@props(['item'])

<form method="POST" action="{{ route("media.shortlist." . ($item->shortlisted_at ? "destroy" : "store"), $item->id) }}">
    @csrf
    @if ($item->shortlisted_at)
        @method('DELETE')
    @endif

    <button
        type="submit"
        class="btn btn-ghost btn-sm h-11 px-2"
        aria-label="{{ $item->shortlisted_at ? "Remove {$item->title} from shortlist" : "Add {$item->title} to shortlist" }}"
    >
        {{ $item->shortlisted_at ? "★ Shortlisted" : "☆ Shortlist" }}
    </button>
</form>
