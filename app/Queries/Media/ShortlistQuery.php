<?php

namespace App\Queries\Media;

use App\Enum\MediaEventTypeName;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The backlog items David has flagged to consume next: shortlisted, and not yet started, finished or abandoned.
 */
class ShortlistQuery
{
    /**
     * Rows in the media index's list shape, dated by when each item was shortlisted, newest first.
     */
    public function execute(): Collection
    {
        return DB::table('media')
            ->join('media_types', 'media.media_type_id', '=', 'media_types.id')
            ->leftJoin('creators', 'media.creator_id', '=', 'creators.id')
            ->select(
                'media.id as id',
                'media.title as title',
                'creators.name as creator',
                'media_types.name as type',
                'media.shortlisted_at as occurred_at',
                DB::raw("TO_CHAR(media.shortlisted_at, 'YYYY FMMonth DD') as formatted_date"),
                'media.note as note'
            )
            ->whereNotNull('media.shortlisted_at')
            ->whereNotExists($this->startedFinishedOrAbandonedEvents(...))
            ->orderBy('media.shortlisted_at', 'desc')
            ->orderBy('media.id', 'desc')
            ->get();
    }

    private function startedFinishedOrAbandonedEvents(Builder $subQuery): void
    {
        $subQuery->select(DB::raw(1))
            ->from('media_events')
            ->join('media_event_types', 'media_events.media_event_type_id', '=', 'media_event_types.id')
            ->whereColumn('media_events.media_id', 'media.id')
            ->whereIn('media_event_types.name', [
                MediaEventTypeName::STARTED,
                MediaEventTypeName::FINISHED,
                MediaEventTypeName::ABANDONED,
            ]);
    }
}
