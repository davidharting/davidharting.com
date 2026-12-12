<?php

use App\Models\Creator;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

test('responds to .md extension with markdown content type', function () {
    /** @var TestCase $this */
    Media::factory()->book()->for(Creator::factory(['name' => 'Author One']))->create(['title' => 'First Markdown Book']);
    Media::factory()->album()->for(Creator::factory(['name' => 'Artist One']))->create(['title' => 'Second Markdown Album']);
    $response = $this->get('/media.md?list=backlog');
    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('text/markdown');
    $response->assertSee('First Markdown Book');
    $response->assertSee('Second Markdown Album');
});

test('empty state', function () {
    /** @var TestCase $this */
    $this->get('/media')
        ->assertStatus(200)
        ->assertSeeText('No items');
});

describe('with data', function () {
    beforeEach(function () {
        // Backlog
        Media::factory()
            ->book()
            ->for(Creator::factory(['name' => 'Author One']))
            ->create(['title' => 'Backlogged Book', 'created_at' => Carbon::parse('2022-01-01')]);

        Media::factory()
            ->album()
            ->for(Creator::factory(['name' => 'Artist One']))
            ->create(['title' => 'Backlogged Album', 'created_at' => Carbon::parse('2023-07-22')]);

        // Activity
        Media::factory()
            ->movie()
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2022-01-06')), 'events')
            ->has(MediaEvent::factory()->finished()->at(Carbon::parse('2022-01-07')), 'events')
            ->create(['title' => 'Watched Movie']);

        Media::factory()
            ->book()
            ->for(Creator::factory(['name' => 'Author Two']))
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2019-10-15')), 'events')
            ->has(MediaEvent::factory()->state(['comment' => 'It was great!'])->finished()->at(Carbon::parse('2019-12-26')), 'events')
            ->create(['title' => 'Read Book', 'note' => 'Recommended by George']);

        Media::factory()
            ->album()
            ->for(Creator::factory(['name' => 'Artist Two']))
            ->has(MediaEvent::factory()->finished()->at(Carbon::parse('2018-9-6')), 'events')
            ->create(['title' => 'Listened Album']);

        // In Progress
        Media::factory()
            ->book()
            ->for(Creator::factory(['name' => 'Author Three']))
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2024-12-29')), 'events')
            ->create(['title' => 'Reading Book']);
    });

    test('Backlog', function () {
        /** @var TestCase $this */
        $this->get('/media?list=backlog')
            ->assertStatus(200)
            ->assertSeeTextInOrder([
                '2023 July 22',
                'Backlogged Album',
                'Artist One',
                '2022 January 01',
                'Backlogged Book',
                'Author One',
            ])
            ->assertDontSeeText('Watched Movie')
            ->assertDontSeeText('Listened Album')
            ->assertDontSeeText('Read Book')
            ->assertDontSeeText('Reading Book');
    });

    test('Backlog as admin', function () {
        /** @var TestCase $this */
        $this->actingAs(User::factory(['is_admin' => true])->create());

        $this->get('/media?list=backlog')
            ->assertStatus(200)
            ->assertSeeTextInOrder([
                '2023 July 22',
                'Backlogged Album',
                'Artist One',
                '2022 January 01',
                'Backlogged Book',
                'Author One',
            ]);
    });

    test('In Progress', function () {
        /** @var TestCase $this */
        $this->get('/media?list=in-progress')
            ->assertStatus(200)
            ->assertSeeTextInOrder([
                '2024 December 29',
                'Reading Book',
                'Author Three',
            ])
            ->assertDontSeeText('Backlogged Album')
            ->assertDontSeeText('Backlogged Book')
            ->assertDontSeeText('Watched Movie')
            ->assertDontSeeText('Listened Album')
            ->assertDontSeeText('Read Book');
    });

    test('In Progress as admin', function () {
        /** @var TestCase $this */
        $this->actingAs(User::factory(['is_admin' => true])->create());

        $this->get('/media?list=in-progress')
            ->assertStatus(200)
            ->assertSeeTextInOrder([
                '2024 December 29',
                'Reading Book',
                'Author Three',
            ]);
    });

    test('Finished (default)', function () {
        /** @var TestCase $this */
        $this->get('/media')
            ->assertStatus(200)
            ->assertSeeTextInOrder([
                '2022 January 07',
                'Watched Movie',

                '2019 December 26',
                'Read Book',
                'Author Two',

                '2018 September 06',
                'Listened Album',
                'Artist Two',
            ])
            ->assertDontSeeText('Backlogged Album')
            ->assertDontSeeText('Backlogged Book')
            ->assertDontSeeText('Reading Book');
    });

    describe('admin edit link', function () {
        test('guest user cannot see it', function () {
            /** @var TestCase $this */
            $this->get('/media')
                ->assertDontSeeText('Edit');
        });

        test('regular users cannot see it', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => false])->create());

            $this->get('/media')
                ->assertDontSeeText('Edit');
        });

        test('admins can see it', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => true])->create());

            $this->get('/media')
                ->assertSeeText('Edit');
        });
    });

    describe('clickable titles', function () {
        test('guest users see plain text titles', function () {
            /** @var TestCase $this */
            $media = Media::where('title', 'Watched Movie')->first();

            $this->get('/media')
                ->assertSeeText('Watched Movie')
                ->assertDontSee(route('media.show', $media->id));
        });

        test('regular users see plain text titles', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => false])->create());
            $media = Media::where('title', 'Watched Movie')->first();

            $this->get('/media')
                ->assertSeeText('Watched Movie')
                ->assertDontSee(route('media.show', $media->id));
        });

        test('admins see clickable titles linking to detail page', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => true])->create());

            $media = Media::where('title', 'Watched Movie')->first();
            $this->get('/media')
                ->assertSeeText('Watched Movie')
                ->assertSee(route('media.show', $media->id));
        });
    });

    describe('notes', function () {
        test('guest users cannot see note', function () {
            /** @var TestCase $this */
            $this->get('/media')
                ->assertDontSeeText('Recommended by George')
                ->assertDontSeeText('It was great!');
        });

        test('regular users cannot see note', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => false])->create());

            $this->get('/media')
                ->assertDontSeeText('Recommended by George')
                ->assertDontSeeText('It was great!');
        });

        test('admin users see note', function () {
            /** @var TestCase $this */
            $this->actingAs(User::factory(['is_admin' => true])->create());

            $this->get('/media')
                ->assertSeeTextInOrder(['Recommended by George', 'It was great!']);
        });
    });

    // TODO: Test filtering

    test('invalid list parameter redirects to clean URL', function () {
        /** @var TestCase $this */
        $this->get('/media?list=invalid-value')
            ->assertRedirect('/media');
    });

    test('invalid list parameter preserves other valid filters in redirect', function () {
        /** @var TestCase $this */
        $this->get('/media?list=invalid-value&year=2022&type=book')
            ->assertRedirect('/media?year=2022&type=book');
    });
});

describe('Shortlist toggle', function () {
    test('appears only on the backlog list', function (string $url, bool $shown) {
        /** @var TestCase $this */
        $response = $this->get($url)->assertStatus(200);

        $shown
            ? $response->assertSee('name="shortlisted"', false)
            : $response->assertDontSee('name="shortlisted"', false);
    })->with([
        'backlog' => ['/media?list=backlog', true],
        'finished' => ['/media', false],
        'in progress' => ['/media?list=in-progress', false],
    ]);

    test('narrows the backlog to shortlisted items, most recently shortlisted first', function () {
        /** @var TestCase $this */
        Media::factory()->book()->for(Creator::factory(['name' => 'Author One']))
            ->create(['title' => 'Older Pick', 'shortlisted_at' => Carbon::parse('2026-11-02')]);
        Media::factory()->movie()->for(Creator::factory(['name' => 'Director One']))
            ->create(['title' => 'Newer Pick', 'shortlisted_at' => Carbon::parse('2026-12-01')]);
        Media::factory()->book()->create(['title' => 'Plain Backlog Book']);

        $this->get('/media?list=backlog&shortlisted=1')
            ->assertStatus(200)
            ->assertSeeInOrder(['name="shortlisted"', 'checked'], false)
            ->assertSeeTextInOrder([
                '2026 December 01',
                'Newer Pick',
                'Director One',
                '2026 November 02',
                'Older Pick',
                'Author One',
            ])
            ->assertDontSeeText('Plain Backlog Book');
    });

    test('is off by default, showing the whole backlog', function () {
        /** @var TestCase $this */
        Media::factory()->shortlisted()->create(['title' => 'Shortlisted Pick']);
        Media::factory()->create(['title' => 'Plain Backlog Item']);

        $this->get('/media?list=backlog')
            ->assertSeeText('Shortlisted Pick')
            ->assertSeeText('Plain Backlog Item')
            ->assertDontSee('checked', false);
    });

    test('combines with the type filter', function () {
        /** @var TestCase $this */
        Media::factory()->book()->shortlisted()->create(['title' => 'Shortlisted Book']);
        Media::factory()->movie()->shortlisted()->create(['title' => 'Shortlisted Movie']);

        $this->get('/media?list=backlog&shortlisted=1&type=book')
            ->assertSeeText('Shortlisted Book')
            ->assertDontSeeText('Shortlisted Movie');
    });

    test('hides remarks from visitors who are not admins', function () {
        /** @var TestCase $this */
        Media::factory()->shortlisted()->create(['title' => 'Remarked Pick', 'note' => 'Private remark']);

        $this->get('/media?list=backlog&shortlisted=1')
            ->assertSeeText('Remarked Pick')
            ->assertDontSeeText('Private remark');

        $this->actingAs(User::factory(['is_admin' => false])->create())
            ->get('/media?list=backlog&shortlisted=1')
            ->assertDontSeeText('Private remark');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/media?list=backlog&shortlisted=1')
            ->assertSeeText('Private remark');
    });
});
