<?php

use Tests\Support\RenderedHead;
use Tests\TestCase;

test('anyone can open the text transformer without logging in', function () {
    /** @var TestCase $this */
    $response = $this->get('/tools/text');

    $response->assertOk();
    $response->assertSeeText('Text transformer');
    $response->assertSee('x-data="textTransformer"', escape: false);
});

test('the text transformer has a title and description for link previews', function () {
    /** @var TestCase $this */
    $head = RenderedHead::from($this->get(route('tools.text')));

    expect($head->title)->toContain('Text transformer');
    expect($head->meta('description'))->toBe('Turn text into Unicode superscript, subscript or small caps');
});
