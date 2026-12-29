<?php

use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

describe('Backlog page', function () {
    test('shows admins a button to add or remove each item', function () {
        /** @var TestCase $this */
        Media::factory()->create(['title' => 'Plain Pick']);
        Media::factory()->shortlisted()->create(['title' => 'Starred Pick']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/media/backlog')
            ->assertSee('aria-label="Add Plain Pick to shortlist"', false)
            ->assertSee('aria-label="Remove Starred Pick from shortlist"', false);
    });

    test('hides the button from guests and non-admins', function () {
        /** @var TestCase $this */
        Media::factory()->create(['title' => 'Plain Pick']);

        $this->get('/media/backlog')->assertDontSee('to shortlist', false);
        $this->actingAs(User::factory(['is_admin' => false])->create())
            ->get('/media/backlog')
            ->assertDontSee('to shortlist', false);
    });

    test('shows no button on the other pages', function () {
        /** @var TestCase $this */
        $this->actingAs(User::factory()->admin()->create())
            ->get('/media/in-progress')
            ->assertDontSee('to shortlist', false);
    });
});

describe('store()', function () {
    test('lets an admin shortlist an item and returns to the page they were on', function () {
        /** @var TestCase $this */
        $this->travelTo(Carbon::parse('2026-12-19 08:00:00'));
        $media = Media::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from('/media/backlog?type=book')
            ->post(route('media.shortlist.store', $media))
            ->assertRedirect('/media/backlog?type=book');

        expect($media->fresh()->shortlisted_at->toDateTimeString())->toBe('2026-12-19 08:00:00');
    });

    test('refuses non-admins and sends guests to log in', function () {
        /** @var TestCase $this */
        $media = Media::factory()->create();

        $this->post(route('media.shortlist.store', $media))->assertRedirect(route('login'));
        $this->actingAs(User::factory(['is_admin' => false])->create())
            ->post(route('media.shortlist.store', $media))
            ->assertForbidden();

        expect($media->fresh()->shortlisted_at)->toBeNull();
    });
});

describe('destroy()', function () {
    test('lets an admin take an item off the shortlist', function () {
        /** @var TestCase $this */
        $media = Media::factory()->shortlisted()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from('/media/backlog?shortlisted=1')
            ->delete(route('media.shortlist.destroy', $media))
            ->assertRedirect('/media/backlog?shortlisted=1');

        expect($media->fresh()->shortlisted_at)->toBeNull();
    });

    test('refuses non-admins', function () {
        /** @var TestCase $this */
        $media = Media::factory()->shortlisted()->create();

        $this->actingAs(User::factory(['is_admin' => false])->create())
            ->delete(route('media.shortlist.destroy', $media))
            ->assertForbidden();

        expect($media->fresh()->shortlisted_at)->not->toBeNull();
    });
});
