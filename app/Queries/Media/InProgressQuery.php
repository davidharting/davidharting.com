<?php

namespace App\Queries\Media;

use App\Enum\MediaEventTypeName;
use App\Enum\MediaTypeName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InProgressQuery
{
    /**
     * @param  ?MediaTypeName  $type  Only this media type, or every type when null.
     */
    public function __construct(
        public ?MediaTypeName $type = null,
    ) {}

    public function execute(): Collection
    {

        $query = DB::table('media')
            ->join('media_types', 'media.media_type_id', '=', 'media_types.id')
            ->join('media_events as started_events', 'media.id', '=', 'started_events.media_id')
            ->join('media_event_types', 'started_events.media_event_type_id', '=', 'media_event_types.id')
            ->leftJoin('creators', 'creators.id', '=', 'media.creator_id')
            ->where('media_event_types.name', MediaEventTypeName::STARTED);

        $query->whereNotExists(function ($subQuery) {
            $subQuery->select(DB::raw(1))
                ->from('media_events as done_events')
                ->join('media_event_types as second_event_types', 'done_events.media_event_type_id', '=', 'second_event_types.id')
                ->whereRaw('done_events.media_id = media.id')
                ->whereColumn('done_events.media_id', 'media.id')
                ->whereIn('second_event_types.name', [MediaEventTypeName::FINISHED, MediaEventTypeName::ABANDONED]);
        });

        $query->select(
            'media.id as id',
            'media.title as title',
            'creators.name as creator',
            'media_types.name as type',
            'started_events.occurred_at as occurred_at',
            DB::raw("TO_CHAR(started_events.occurred_at, 'YYYY FMMonth DD') as formatted_date"),
            'media.note as note'
        );

        if ($this->type !== null) {
            $query->where('media_types.name', $this->type);
        }

        $query->orderBy('started_events.occurred_at', 'desc');

        return $query->get();
    }
}
