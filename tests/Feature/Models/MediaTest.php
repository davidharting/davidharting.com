<?php

use App\Models\Media;
use Illuminate\Support\Carbon;
use Tests\TestCase;

test('factory', function () {
    $media = Media::factory()->create();
    $this->assertNotNull($media);
    $this->assertNotNull($media->creator->name);

    $media = Media::factory()->create(['creator_id' => null]);
    $this->assertNull($media->creator);
});

test('is not shortlisted by default', function () {
    /** @var TestCase $this */
    $media = Media::factory()->create();

    $this->assertNull($media->refresh()->shortlisted_at);
});

test('reads the shortlist time back as a date', function () {
    /** @var TestCase $this */
    $media = Media::factory()->create(['shortlisted_at' => '2026-12-11 09:30:00']);

    $this->assertInstanceOf(Carbon::class, $media->refresh()->shortlisted_at);
    $this->assertSame('2026-12-11 09:30:00', $media->shortlisted_at->format('Y-m-d H:i:s'));
});
