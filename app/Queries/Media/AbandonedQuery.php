<?php

namespace App\Queries\Media;

use App\Enum\MediaTrackingStatus;
use App\Enum\MediaTypeName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The media David has abandoned, read from the `media_tracking_summary` view.
 */
class AbandonedQuery
{
    /**
     * @param  ?MediaTypeName  $type  Only this media type, or every type when null.
     */
    public function __construct(
        public ?MediaTypeName $type = null,
    ) {}

    /**
     * Rows shaped like the other media list queries, most recently abandoned first, `occurred_at` being the abandon date.
     */
    public function execute(): Collection
    {
        $query = DB::table('media_tracking_summary')
            ->select(
                'media_id as id',
                'title',
                'creator',
                'media_type as type',
                'abandoned_at as occurred_at',
                DB::raw("TO_CHAR(abandoned_at, 'YYYY FMMonth DD') as formatted_date"),
                'note'
            )
            ->where('current_status', MediaTrackingStatus::Abandoned->value)
            ->orderBy('abandoned_at', 'desc')
            ->orderBy('media_id', 'desc');

        if ($this->type !== null) {
            $query->where('media_type', $this->type->value);
        }

        return $query->get();
    }
}
