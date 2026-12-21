<?php

use App\Models\Media;
use App\Models\Note;
use App\Models\User;
use Tests\TestCase;

test('a guest does not get the remarks an admin saw on the markdown media log', function () {
    /** @var TestCase $this */
    $privateRemark = 'Private remark about this book';
    Media::factory()->book()->create(['title' => 'Public Book', 'note' => $privateRemark]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/media.md?list=backlog')
        ->assertSee($privateRemark);

    auth()->logout();

    $this->get('/media.md?list=backlog')
        ->assertSuccessful()
        ->assertSee('Public Book')
        ->assertDontSee($privateRemark);
});

test('a guest does not get the draft notes an admin saw on the markdown notes index', function () {
    /** @var TestCase $this */
    $draftTitle = 'Draft Note Title';
    Note::factory()->create(['visible' => true, 'title' => 'Published Note']);
    Note::factory()->create(['visible' => false, 'title' => $draftTitle]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/notes.md')
        ->assertSee($draftTitle);

    auth()->logout();

    $this->get('/notes.md')
        ->assertSuccessful()
        ->assertSee('Published Note')
        ->assertDontSee($draftTitle);
});
