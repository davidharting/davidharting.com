<?php

namespace App\Models;

use App\Enum\MediaEventTypeName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'media_id',
        'media_event_type_id',
        'occurred_at',
        'comment',
    ];

    protected $casts = [
        'occurred_at' => 'datetime:Y-m-d H:i:s.uO',
    ];

    protected static function booted(): void
    {
        static::created(fn (MediaEvent $event) => $event->clearShortlistIfStatusChange());

        static::updated(function (MediaEvent $event): void {
            if ($event->wasChanged(['media_event_type_id', 'media_id'])) {
                $event->clearShortlistIfStatusChange();
            }
        });
    }

    private function clearShortlistIfStatusChange(): void
    {
        if (MediaEventType::find($this->media_event_type_id)?->name !== MediaEventTypeName::COMMENT) {
            Media::whereKey($this->media_id)->update(['shortlisted_at' => null]);
        }
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function mediaEventType(): BelongsTo
    {
        return $this->belongsTo(MediaEventType::class);
    }
}
