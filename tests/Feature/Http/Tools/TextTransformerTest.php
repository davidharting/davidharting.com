<?php

use Illuminate\Support\Facades\Vite;
use Tests\Support\RenderedHead;
use Tests\TestCase;

test('shows the page to logged-out visitors', function () {
    /** @var TestCase $this */
    $this->get('/tools/text')
        ->assertOk()
        ->assertSeeText('Text transformer');
});

test('loads the transformer script', function () {
    /** @var TestCase $this */
    $this->get('/tools/text')
        ->assertSee(Vite::asset('resources/js/text-transformer.js'), escape: false);
});

test("loads Livewire's script, which brings Alpine", function () {
    /** @var TestCase $this */
    // data-update-uri only appears on Livewire's script tag.
    $this->get('/tools/text')
        ->assertSee('data-update-uri', escape: false);
});

test('has a title and description for link previews', function () {
    /** @var TestCase $this */
    $head = RenderedHead::from($this->get('/tools/text'));

    expect($head->title)->toBe('Text transformer - davidharting.com');
    expect($head->meta('description'))->toBe('Turn text into Unicode superscript, subscript or small caps');
});
