<?php

use App\Models\Media;
use App\Models\MediaEvent;
use App\Queries\Media\ShortlistQuery;
use Illuminate\Support\Carbon;
use Tests\TestCase;

test('returns shortlisted items that are still in the backlog', function () {
    /** @var TestCase $this */
    $commentedPick = Media::factory()->shortlisted()
        ->has(MediaEvent::factory()->comment('Heard good things'), 'events')
        ->create(['title' => 'Commented Pick']);

    Media::factory()->create(['title' => 'Not Shortlisted']);
    foreach (['started', 'finished', 'abandoned'] as $state) {
        Media::factory()->shortlisted()
            ->has(MediaEvent::factory()->{$state}(), 'events')
            ->create(['title' => "{$state} pick"]);
    }

    expect((new ShortlistQuery)->execute()->pluck('id')->all())->toBe([$commentedPick->id]);
});

test('orders by when each item was shortlisted, newest first', function () {
    /** @var TestCase $this */
    $older = Media::factory()->create(['shortlisted_at' => Carbon::parse('2026-01-01')]);
    $newer = Media::factory()->create(['shortlisted_at' => Carbon::parse('2026-06-01')]);

    $result = (new ShortlistQuery)->execute();

    expect($result->pluck('id')->all())->toBe([$newer->id, $older->id]);
    expect($result->first()->formatted_date)->toBe('2026 June 01');
});
