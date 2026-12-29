<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    use HasFactory;

    protected $fillable = ['year', 'title', 'note', 'media_type_id', 'creator_id', 'shortlisted_at', 'created_at', 'updated_at'];

    // TODO: Add enum and cast for MediaType

    protected function casts(): array
    {
        return [
            'shortlisted_at' => 'datetime',
        ];
    }

    /**
     * Whether the item is flagged to consume next. Starting, finishing or abandoning it clears the flag.
     */
    public function isShortlisted(): bool
    {
        return $this->shortlisted_at !== null;
    }

    /**
     * Flags the item to consume next and saves it; an item already shortlisted keeps its original date.
     */
    public function shortlist(): void
    {
        $this->markShortlisted(true);
        $this->save();
    }

    /**
     * Takes the item off the shortlist and saves it.
     */
    public function unshortlist(): void
    {
        $this->markShortlisted(false);
        $this->save();
    }

    /**
     * Sets or clears the shortlist flag without saving; an item already shortlisted keeps its original date.
     */
    public function markShortlisted(bool $shortlisted): void
    {
        $this->shortlisted_at = $shortlisted ? ($this->shortlisted_at ?? now()) : null;
    }

    public function mediaType(): BelongsTo
    {
        return $this->belongsTo(MediaType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MediaEvent::class);
    }

    /**
     * Match media by its identity: title, media type and creator. The title is
     * compared case-insensitively, so "dune" finds "Dune". A null creator
     * matches only media that has no creator.
     *
     * The year is deliberately not part of the identity: it is optional, and
     * an item added without one must still match the same item with one.
     *
     * @param  Builder<Media>  $query
     */
    #[Scope]
    protected function identifiedBy(Builder $query, string $title, int $mediaTypeId, ?int $creatorId): void
    {
        $query->whereRaw('lower(title) = lower(?)', [$title])
            ->where('media_type_id', $mediaTypeId)
            ->where('creator_id', $creatorId);
    }
}
