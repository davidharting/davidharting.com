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
    $response = $this->get('/media/backlog.md');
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
        $this->get('/media/backlog')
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

        $this->get('/media/backlog')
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
        $this->get('/media/in-progress')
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

        $this->get('/media/in-progress')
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

    describe('legacy list links', function () {
        test('redirect to the matching page, keeping the filters it has', function (string $from, string $to) {
            /** @var TestCase $this */
            $this->get($from)->assertRedirect($to);
        })->with([
            'backlog' => ['/media?list=backlog&type=book', '/media/backlog?type=book'],
            'in progress' => ['/media?list=in-progress', '/media/in-progress'],
            'finished' => ['/media?list=finished&year=2022&type=book', '/media?year=2022&type=book'],
            'unknown' => ['/media?list=invalid-value&year=2022', '/media?year=2022'],
        ]);
    });

    test('empty filters redirect to a clean URL', function (string $from, string $to) {
        /** @var TestCase $this */
        $this->get($from)->assertRedirect($to);
    })->with([
        'finished' => ['/media?year=&type=book', '/media?type=book'],
        'in progress' => ['/media/in-progress?type=', '/media/in-progress'],
        'backlog' => ['/media/backlog?type=', '/media/backlog'],
        'abandoned' => ['/media/abandoned?type=', '/media/abandoned'],
        'legacy list' => ['/media?list=backlog&type=', '/media/backlog'],
    ]);

    test('an unknown type is ignored rather than failing', function () {
        /** @var TestCase $this */
        $this->get('/media?type=bogus')
            ->assertStatus(200)
            ->assertSeeText('Watched Movie');
    });
});

describe('tabs', function () {
    test('link every status page and mark the current one', function (string $url, string $current) {
        /** @var TestCase $this */
        $this->get($url)
            ->assertSee(route('media.in-progress'))
            ->assertSee(route('media.backlog'))
            ->assertSee(route('media.abandoned'))
            ->assertSeeInOrder(['aria-current="page"', $current], false);
    })->with([
        'finished' => ['/media', 'Finished'],
        'in progress' => ['/media/in-progress', 'In progress'],
        'backlog' => ['/media/backlog', 'Backlog'],
        'abandoned' => ['/media/abandoned', 'Abandoned'],
    ]);
});

describe('filters per page', function () {
    test('only Finished offers a year filter', function (string $url, bool $hasYear) {
        /** @var TestCase $this */
        $response = $this->get($url)->assertSee('name="type"', false);

        $hasYear
            ? $response->assertSee('name="year"', false)
            : $response->assertDontSee('name="year"', false);
    })->with([
        'finished' => ['/media', true],
        'in progress' => ['/media/in-progress', false],
        'backlog' => ['/media/backlog', false],
        'abandoned' => ['/media/abandoned', false],
    ]);

    test('In progress filters by type', function () {
        /** @var TestCase $this */
        Media::factory()->book()->has(MediaEvent::factory()->started(), 'events')->create(['title' => 'Reading Book']);
        Media::factory()->movie()->has(MediaEvent::factory()->started(), 'events')->create(['title' => 'Watching Movie']);

        $this->get('/media/in-progress?type=book')
            ->assertSeeText('Reading Book')
            ->assertDontSeeText('Watching Movie');
    });
});

describe('Abandoned', function () {
    test('lists abandoned items, most recently abandoned first', function () {
        /** @var TestCase $this */
        Media::factory()->book()->for(Creator::factory(['name' => 'Author One']))
            ->has(MediaEvent::factory()->abandoned()->at(Carbon::parse('2025-03-01')), 'events')
            ->create(['title' => 'Dropped Earlier']);
        Media::factory()->game()
            ->has(MediaEvent::factory()->abandoned()->at(Carbon::parse('2025-09-14')), 'events')
            ->create(['title' => 'Dropped Recently']);
        Media::factory()->book()
            ->has(MediaEvent::factory()->abandoned()->at(Carbon::parse('2025-01-01')), 'events')
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2025-02-01')), 'events')
            ->create(['title' => 'Picked Back Up']);
        Media::factory()->book()->create(['title' => 'Never Started']);

        $this->get('/media/abandoned')
            ->assertStatus(200)
            ->assertSeeTextInOrder(['2025 September 14', 'Dropped Recently', '2025 March 01', 'Dropped Earlier', 'Author One'])
            ->assertDontSeeText('Picked Back Up')
            ->assertDontSeeText('Never Started');
    });

    test('filters by type', function () {
        /** @var TestCase $this */
        Media::factory()->book()->has(MediaEvent::factory()->abandoned(), 'events')->create(['title' => 'Dropped Book']);
        Media::factory()->movie()->has(MediaEvent::factory()->abandoned(), 'events')->create(['title' => 'Dropped Movie']);

        $this->get('/media/abandoned?type=movie')
            ->assertSeeText('Dropped Movie')
            ->assertDontSeeText('Dropped Book');
    });

    test('hides remarks from visitors who are not admins', function () {
        /** @var TestCase $this */
        Media::factory()->has(MediaEvent::factory()->abandoned(), 'events')->create(['title' => 'Dropped', 'note' => 'Private remark']);

        $this->get('/media/abandoned')->assertSeeText('Dropped')->assertDontSeeText('Private remark');
        $this->actingAs(User::factory()->admin()->create())->get('/media/abandoned')->assertSeeText('Private remark');
    });
});
