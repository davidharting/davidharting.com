<?php

use App\Models\Media;
use App\Models\MediaEvent;
use App\Queries\Media\ShortlistQuery;
use Illuminate\Support\Carbon;
use Tests\TestCase;

test('leaves out items that are not shortlisted', function () {
    /** @var TestCase $this */
    $shortlisted = Media::factory()->shortlisted()->create();
    Media::factory()->create();

    expect((new ShortlistQuery)->execute()->pluck('id')->all())->toBe([$shortlisted->id]);
});

test('leaves out shortlisted items once they are underway or done', function (string $eventState) {
    /** @var TestCase $this */
    Media::factory()->shortlisted()
        ->has(MediaEvent::factory()->{$eventState}(), 'events')
        ->create();

    expect((new ShortlistQuery)->execute())->toBeEmpty();
})->with(['started', 'finished', 'abandoned']);

test('keeps a shortlisted item that only has comments', function () {
    /** @var TestCase $this */
    $commented = Media::factory()->shortlisted()
        ->has(MediaEvent::factory()->comment('Heard good things'), 'events')
        ->create();

    expect((new ShortlistQuery)->execute()->pluck('id')->all())->toBe([$commented->id]);
});

test('orders newest shortlisted first and dates each row by when it was shortlisted', function () {
    /** @var TestCase $this */
    $older = Media::factory()->create(['shortlisted_at' => Carbon::parse('2026-01-01')]);
    $newer = Media::factory()->create(['shortlisted_at' => Carbon::parse('2026-06-01')]);

    $result = (new ShortlistQuery)->execute();

    expect($result->pluck('id')->all())->toBe([$newer->id, $older->id]);
    expect($result->first()->formatted_date)->toBe('2026 June 01');
});
