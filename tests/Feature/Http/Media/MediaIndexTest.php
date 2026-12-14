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

    test('an unknown type is ignored rather than failing', function () {
        /** @var TestCase $this */
        $this->get('/media?type=bogus')
            ->assertStatus(200)
            ->assertSeeText('Watched Movie')
            ->assertSeeText('Read Book');
    });
});

describe('redirects', function () {
    test('old list links move permanently to the matching page, keeping the filters it has', function (string $from, string $to) {
        /** @var TestCase $this */
        $this->get($from)->assertStatus(301)->assertRedirect($to);
    })->with([
        'backlog' => ['/media?list=backlog&type=book', '/media/backlog?type=book'],
        'in progress' => ['/media?list=in-progress', '/media/in-progress'],
        'finished' => ['/media?list=finished&year=2022&type=book', '/media?year=2022&type=book'],
        'unknown' => ['/media?list=invalid-value&year=2022', '/media?year=2022'],
        'malformed' => ['/media?list[]=backlog', '/media'],
    ]);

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

    test('a malformed type is ignored rather than failing', function () {
        /** @var TestCase $this */
        $this->get('/media/backlog?type[]=book')->assertStatus(200);
    });
});

describe('tabs', function () {
    test('link every status page and mark only the current one', function (string $url, string $current) {
        /** @var TestCase $this */
        $html = $this->get($url)
            ->assertSee(route('media.in-progress'))
            ->assertSee(route('media.backlog'))
            ->assertSee(route('media.abandoned'))
            ->getContent();

        preg_match_all('/aria-current="page"\s*>\s*(Finished|In progress|Backlog|Abandoned)\s*<\/a>/', $html, $marked);
        expect($marked[1])->toBe([$current]);
    })->with([
        'finished' => ['/media', 'Finished'],
        'in progress' => ['/media/in-progress', 'In progress'],
        'backlog' => ['/media/backlog', 'Backlog'],
        'abandoned' => ['/media/abandoned', 'Abandoned'],
    ]);

    test('keep the type filter when switching pages', function () {
        /** @var TestCase $this */
        $this->get('/media/abandoned?type=book')
            ->assertSee(route('media.backlog', ['type' => 'book']))
            ->assertSee(route('media.index', ['type' => 'book']));
    });
});

describe('filters per page', function () {
    test('Finished offers year and type filters', function () {
        /** @var TestCase $this */
        $this->get('/media')
            ->assertSee('name="year"', false)
            ->assertSee('name="type"', false);
    });

    test('the other status pages offer only a type filter', function (string $url) {
        /** @var TestCase $this */
        $this->get($url)
            ->assertSee('name="type"', false)
            ->assertDontSee('name="year"', false);
    })->with(['/media/in-progress', '/media/backlog', '/media/abandoned']);

    test('each status page filters by type', function (string $url, string $eventState) {
        /** @var TestCase $this */
        $book = Media::factory()->book();
        $movie = Media::factory()->movie();
        if ($eventState !== 'none') {
            $book = $book->has(MediaEvent::factory()->{$eventState}(), 'events');
            $movie = $movie->has(MediaEvent::factory()->{$eventState}(), 'events');
        }
        $book->create(['title' => 'The Book']);
        $movie->create(['title' => 'The Movie']);

        $this->get($url.'?type=book')
            ->assertSeeText('The Book')
            ->assertDontSeeText('The Movie');
    })->with([
        'in progress' => ['/media/in-progress', 'started'],
        'backlog' => ['/media/backlog', 'none'],
        'abandoned' => ['/media/abandoned', 'abandoned'],
    ]);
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

    test('moves an item started again after being abandoned to In progress', function () {
        /** @var TestCase $this */
        Media::factory()
            ->has(MediaEvent::factory()->abandoned()->at(Carbon::parse('2025-01-01')), 'events')
            ->has(MediaEvent::factory()->started()->at(Carbon::parse('2025-02-01')), 'events')
            ->create(['title' => 'Picked Back Up']);

        $this->get('/media/abandoned')->assertDontSeeText('Picked Back Up');
        $this->get('/media/in-progress')->assertSeeText('Picked Back Up');
    });

    test('shows remarks only to admins', function () {
        /** @var TestCase $this */
        Media::factory()->has(MediaEvent::factory()->abandoned(), 'events')->create(['title' => 'Dropped', 'note' => 'Private remark']);

        $this->get('/media/abandoned')->assertSeeText('Dropped')->assertDontSeeText('Private remark');
        $this->actingAs(User::factory(['is_admin' => false])->create())->get('/media/abandoned')->assertDontSeeText('Private remark');
        $this->actingAs(User::factory()->admin()->create())->get('/media/abandoned')->assertSeeText('Private remark');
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
        'backlog' => ['/media/backlog', true],
        'finished' => ['/media', false],
        'in progress' => ['/media/in-progress', false],
        'abandoned' => ['/media/abandoned', false],
    ]);

    test('narrows the backlog to shortlisted items, most recently shortlisted first', function () {
        /** @var TestCase $this */
        Media::factory()->book()->for(Creator::factory(['name' => 'Author One']))
            ->create(['title' => 'Older Pick', 'shortlisted_at' => Carbon::parse('2026-11-02')]);
        Media::factory()->movie()->for(Creator::factory(['name' => 'Director One']))
            ->create(['title' => 'Newer Pick', 'shortlisted_at' => Carbon::parse('2026-12-01')]);
        Media::factory()->book()->create(['title' => 'Plain Backlog Book']);

        $response = $this->get('/media/backlog?shortlisted=1');

        expect($response->getContent())->toMatch('/name="shortlisted"[^>]*checked/');
        $response
            ->assertSeeText('Newest shortlisted first')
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

        $response = $this->get('/media/backlog')
            ->assertSeeText('Shortlisted Pick')
            ->assertSeeText('Plain Backlog Item');

        expect($response->getContent())->not->toMatch('/name="shortlisted"[^>]*checked/');
    });

    test('combines with the type filter', function () {
        /** @var TestCase $this */
        Media::factory()->book()->shortlisted()->create(['title' => 'Shortlisted Book']);
        Media::factory()->movie()->shortlisted()->create(['title' => 'Shortlisted Movie']);

        $this->get('/media/backlog?shortlisted=1&type=book')
            ->assertSeeText('Shortlisted Book')
            ->assertDontSeeText('Shortlisted Movie');
    });

    test('hides remarks from visitors who are not admins', function () {
        /** @var TestCase $this */
        Media::factory()->shortlisted()->create(['title' => 'Remarked Pick', 'note' => 'Private remark']);

        $this->get('/media/backlog?shortlisted=1')
            ->assertSeeText('Remarked Pick')
            ->assertDontSeeText('Private remark');

        $this->actingAs(User::factory(['is_admin' => false])->create())
            ->get('/media/backlog?shortlisted=1')
            ->assertDontSeeText('Private remark');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/media/backlog?shortlisted=1')
            ->assertSeeText('Private remark');
    });

    test('says so when nothing is shortlisted', function () {
        /** @var TestCase $this */
        Media::factory()->create(['title' => 'Plain Backlog Item']);

        $this->get('/media/backlog?shortlisted=1')
            ->assertSeeText('Nothing shortlisted yet.')
            ->assertDontSeeText('Plain Backlog Item');
    });

    test('survives the redirect from an old backlog link', function () {
        /** @var TestCase $this */
        $this->get('/media?list=backlog&shortlisted=1')->assertRedirect('/media/backlog?shortlisted=1')->assertStatus(301);
    });
});
