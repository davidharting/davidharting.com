<?php

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\ViewMedia;
use App\Models\Media;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

test('shortlisting an item from the table stamps when it was shortlisted', function () {
    /** @var TestCase $this */
    Carbon::setTestNow('2026-12-11 12:00:00');
    $media = Media::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListMedia::class)
        ->assertActionHasLabel(TestAction::make('toggleShortlist')->table($media), 'Shortlist')
        ->callAction(TestAction::make('toggleShortlist')->table($media));

    expect($media->fresh()->shortlisted_at->toDateTimeString())->toBe('2026-12-11 12:00:00');
});

test('unshortlisting an item from its page takes it off the shortlist', function () {
    /** @var TestCase $this */
    $media = Media::factory()->shortlisted()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ViewMedia::class, ['record' => $media->id])
        ->assertActionHasLabel('toggleShortlist', 'Unshortlist')
        ->callAction('toggleShortlist');

    expect($media->fresh()->shortlisted_at)->toBeNull();
});

test('filters the table down to shortlisted items', function () {
    /** @var TestCase $this */
    $shortlisted = Media::factory()->shortlisted()->create();
    $other = Media::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ListMedia::class)
        ->filterTable('shortlisted_at', true)
        ->assertCanSeeTableRecords([$shortlisted])
        ->assertCanNotSeeTableRecords([$other]);
});
