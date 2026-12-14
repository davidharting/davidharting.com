<?php

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\ViewMedia;
use App\Models\Media;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

test('adding an item to the shortlist from the table stamps when it was shortlisted', function () {
    /** @var TestCase $this */
    $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));
    $media = Media::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListMedia::class)
        ->assertActionHasLabel(TestAction::make('toggleShortlist')->table($media), 'Add to shortlist')
        ->callAction(TestAction::make('toggleShortlist')->table($media))
        ->assertNotified('Added to shortlist');

    expect($media->fresh()->shortlisted_at->toDateTimeString())->toBe('2026-12-11 12:00:00');
});

test('removing an item from the shortlist on its page clears the flag', function () {
    /** @var TestCase $this */
    $media = Media::factory()->shortlisted()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ViewMedia::class, ['record' => $media->id])
        ->assertActionHasLabel('toggleShortlist', 'Remove from shortlist')
        ->callAction('toggleShortlist')
        ->assertNotified('Removed from shortlist');

    expect($media->fresh()->shortlisted_at)->toBeNull();
});

test('filters the table down to shortlisted items', function () {
    /** @var TestCase $this */
    $shortlisted = Media::factory()->shortlisted()->create();
    $notShortlisted = Media::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListMedia::class)
        ->filterTable('shortlisted_at', true)
        ->assertCanSeeTableRecords([$shortlisted])
        ->assertCanNotSeeTableRecords([$notShortlisted]);
});

test('non-admins cannot open an item to shortlist it', function () {
    /** @var TestCase $this */
    $media = Media::factory()->create();

    Livewire::actingAs(User::factory(['is_admin' => false])->create())
        ->test(ViewMedia::class, ['record' => $media->id])
        ->assertForbidden();
});
