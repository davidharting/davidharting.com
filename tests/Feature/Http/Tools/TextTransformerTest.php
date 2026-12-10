<?php

use Illuminate\Support\Facades\Vite;
use Tests\Support\RenderedHead;
use Tests\TestCase;

test('opens without logging in', function () {
    /** @var TestCase $this */
    $this->get('/tools/text')
        ->assertOk()
        ->assertSeeText('Text transformer');
});

test('loads its own script and Livewire\'s, which brings Alpine', function () {
    /** @var TestCase $this */
    $this->get('/tools/text')
        ->assertSee(Vite::asset('resources/js/text-transformer.js'), escape: false)
        ->assertSee('data-update-uri', escape: false);
});

test('has a title and description for link previews', function () {
    /** @var TestCase $this */
    $head = RenderedHead::from($this->get('/tools/text'));

    expect($head->title)->toBe('Text transformer - davidharting.com');
    expect($head->meta('description'))->toBe('Turn text into Unicode superscript, subscript or small caps');
});
