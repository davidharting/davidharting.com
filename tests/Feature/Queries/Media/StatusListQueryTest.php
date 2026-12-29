<?php

use App\Enum\MediaEventTypeName;
use App\Enum\MediaTypeName;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Queries\Media\StatusListQuery;
use Illuminate\Support\Carbon;
use Tests\TestCase;

test('example', function () {
    $inProgressBook = Media::factory()
        ->book()
        ->has(MediaEvent::factory()->started()->at(Carbon::parse('2024-12-29')), 'events')
        // Leave Creator ID null to validate left join from media to creators
        ->create(['title' => 'In Progress Book', 'creator_id' => null]);

    Media::factory()
        ->album()
        ->has(MediaEvent::factory()->started()->at(Carbon::parse('2024-11-1')), 'events')
        ->has(MediaEvent::factory()->finished()->at(Carbon::parse('2024-11-3')), 'events')
        ->create(['title' => 'Completed Album']);

    Media::factory()
        ->movie()
        ->has(MediaEvent::factory()->finished()->at(Carbon::parse('2024-10-1')), 'events')
        ->create(['title' => 'Completed Movie']);

    Media::factory()
        ->game()
        ->create(['title' => 'Backlogged Game']);

    $inProgressTvShow = Media::factory()
        ->show()
        ->has(MediaEvent::factory()->started()->at(Carbon::parse('2025-01-01')), 'events')
        ->create(['title' => 'In Progress TV Show']);

    $result = (new StatusListQuery(MediaEventTypeName::STARTED))->execute();
    $this->assertCount(2, $result);

    $this->assertEquals('In Progress TV Show', $result->first()->title);
    $this->assertEquals($inProgressTvShow->id, $result->first()->id);

    $this->assertEquals('In Progress Book', $result->last()->title);
    $this->assertEquals($inProgressBook->id, $result->last()->id);
});

test('comment events do not affect in progress status', function () {
    // Media with started event AND comment events should still be in progress
    $inProgressWithComments = Media::factory()
        ->book()
        ->has(MediaEvent::factory()->started()->at(Carbon::parse('2024-12-01')), 'events')
        ->has(MediaEvent::factory()->comment('Loving chapter 3!')->at(Carbon::parse('2024-12-10')), 'events')
        ->create(['title' => 'Book With Comments']);

    // Media with ONLY comment events (no started) should NOT be in progress
    Media::factory()
        ->book()
        ->has(MediaEvent::factory()->comment('Just a note'), 'events')
        ->create(['title' => 'Only Comment Book']);

    $result = (new StatusListQuery(MediaEventTypeName::STARTED))->execute();
    $this->assertCount(1, $result);
    $this->assertEquals('Book With Comments', $result->first()->title);
});

describe('latest status', function () {
    test('lists an item started again after being abandoned as in progress, once, dated by the restart', function () {
        /** @var TestCase $this */
        $restarted = Media::factory()
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2025-01-01')), 'events')
            ->has(MediaEvent::factory()->abandoned()->at(Carbon::parse('2025-02-01')), 'events')
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2025-06-01')), 'events')
            ->create();

        $inProgress = (new StatusListQuery(MediaEventTypeName::STARTED))->execute();

        expect($inProgress->pluck('id')->all())->toBe([$restarted->id]);
        expect($inProgress->first()->formatted_date)->toBe('2025 June 01');
        expect((new StatusListQuery(MediaEventTypeName::ABANDONED))->execute())->toBeEmpty();
    });

    test('lists an item abandoned on the day it was started as abandoned, by the later-logged event', function () {
        /** @var TestCase $this */
        $sameDay = Carbon::parse('2025-03-01 12:00:00');
        $media = Media::factory()->create();
        MediaEvent::factory()->started()->at($sameDay)->for($media)->create();
        MediaEvent::factory()->abandoned()->at($sameDay)->for($media)->create();

        expect((new StatusListQuery(MediaEventTypeName::ABANDONED))->execute()->pluck('id')->all())->toBe([$media->id]);
        expect((new StatusListQuery(MediaEventTypeName::STARTED))->execute())->toBeEmpty();
    });

    test('filters by type', function () {
        /** @var TestCase $this */
        $book = Media::factory()->book()->has(MediaEvent::factory()->abandoned(), 'events')->create();
        Media::factory()->movie()->has(MediaEvent::factory()->abandoned(), 'events')->create();

        expect((new StatusListQuery(MediaEventTypeName::ABANDONED, MediaTypeName::Book))->execute()->pluck('id')->all())->toBe([$book->id]);
    });
});
