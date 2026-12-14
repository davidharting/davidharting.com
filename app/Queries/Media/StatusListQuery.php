<?php

namespace App\Queries\Media;

use App\Enum\MediaEventTypeName;
use App\Enum\MediaTypeName;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lists the media whose current status is the given one: their latest
 * non-comment event is of that type. Each row is dated by that event,
 * newest first.
 */
class StatusListQuery
{
    public function __construct(
        public MediaEventTypeName $status,
        public ?MediaTypeName $type = null,
    ) {}

    public function execute(): Collection
    {
        $query = DB::table('media')
            ->join('media_types', 'media.media_type_id', '=', 'media_types.id')
            ->leftJoin('creators', 'creators.id', '=', 'media.creator_id')
            ->join('media_events as status_events', 'status_events.media_id', '=', 'media.id')
            ->join('media_event_types as status_event_types', 'status_events.media_event_type_id', '=', 'status_event_types.id')
            ->where('status_event_types.name', $this->status)
            ->whereNotExists($this->laterStatusEvents(...))
            ->select(
                'media.id as id',
                'media.title as title',
                'creators.name as creator',
                'media_types.name as type',
                'status_events.occurred_at as occurred_at',
                DB::raw("TO_CHAR(status_events.occurred_at, 'YYYY FMMonth DD') as formatted_date"),
                'media.note as note'
            )
            ->orderBy('status_events.occurred_at', 'desc')
            ->orderBy('status_events.id', 'desc');

        if ($this->type !== null) {
            $query->where('media_types.name', $this->type);
        }

        return $query->get();
    }

    /**
     * Comments don't change status. Ties on occurred_at fall back to the
     * event id, so same-day events still have one latest.
     */
    private function laterStatusEvents(Builder $later): void
    {
        $later->select(DB::raw(1))
            ->from('media_events as later_events')
            ->join('media_event_types as later_event_types', 'later_events.media_event_type_id', '=', 'later_event_types.id')
            ->whereColumn('later_events.media_id', 'media.id')
            ->where('later_event_types.name', '!=', MediaEventTypeName::COMMENT)
            ->whereRaw('(later_events.occurred_at, later_events.id) > (status_events.occurred_at, status_events.id)');
    }
}
