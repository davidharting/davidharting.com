<?php

use App\Enum\MediaEventTypeName;
use App\Models\Media;
use App\Models\MediaEvent;
use Tests\TestCase;

test('factory', function () {
    /** @var TestCase $this */
    $event = MediaEvent::factory()->create();

    $this->assertEquals(1, MediaEvent::count());
    $this->assertEquals(1, Media::count());

    $media = $event->media;

    MediaEvent::factory(3)->create([
        'media_id' => $media->id,
    ]);

    $this->assertEquals(1, Media::count());
    $this->assertEquals(4, MediaEvent::count());
});

test('from media', function () {
    /** @var TestCase $this */
    Media::factory()->hasEvents(3)->create();
    $this->assertEquals(1, Media::count());
    $this->assertEquals(3, MediaEvent::count());
});

test('casts media event type name to enum', function () {
    /** @var TestCase $this */
    $event = MediaEvent::factory()->create();

    expect($event->mediaEventType->name)->toBeInstanceOf(MediaEventTypeName::class);
});

test('comment factory method creates comment event with text', function () {
    /** @var TestCase $this */
    $event = MediaEvent::factory()->comment('My thoughts on chapter 5')->create();

    expect($event->mediaEventType->name)->toBe(MediaEventTypeName::COMMENT);
    expect($event->comment)->toBe('My thoughts on chapter 5');
});

describe('shortlist', function () {
    test('starting, finishing or abandoning an item takes it off the shortlist', function (string $eventState) {
        /** @var TestCase $this */
        $media = Media::factory()->shortlisted()->create();

        MediaEvent::factory()->{$eventState}()->for($media)->create();

        expect($media->fresh()->shortlisted_at)->toBeNull();
    })->with(['started', 'finished', 'abandoned']);

    test('commenting on an item keeps it on the shortlist', function () {
        /** @var TestCase $this */
        $media = Media::factory()->shortlisted()->create();

        MediaEvent::factory()->comment('Heard good things')->for($media)->create();

        expect($media->fresh()->shortlisted_at)->not->toBeNull();
    });
});
