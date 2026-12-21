<?php

use App\Models\Media;
use App\Models\Note;
use App\Models\User;
use Tests\TestCase;

test('a guest does not get the remarks an admin saw on the markdown media log', function () {
    /** @var TestCase $this */
    Media::factory()->book()->create(['title' => 'Public Book', 'note' => 'Private remark about this book']);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/media.md?list=backlog')
        ->assertSee('Private remark about this book');

    $this->app['auth']->forgetGuards();

    $this->get('/media.md?list=backlog')
        ->assertSuccessful()
        ->assertSee('Public Book')
        ->assertDontSee('Private remark about this book');
});

test('a guest does not get the draft notes an admin saw on the markdown notes index', function () {
    /** @var TestCase $this */
    Note::factory()->create(['visible' => true, 'title' => 'Published Note']);
    Note::factory()->create(['visible' => false, 'title' => 'Draft Note Title']);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/notes.md')
        ->assertSee('Draft Note Title');

    $this->app['auth']->forgetGuards();

    $this->get('/notes.md')
        ->assertSuccessful()
        ->assertSee('Published Note')
        ->assertDontSee('Draft Note Title');
});
