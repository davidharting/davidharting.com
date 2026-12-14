<?php

use App\Mcp\Servers\AdminServer;
use App\Mcp\Tools\Admin\QueryMedia;
use App\Models\Creator;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Tests\TestCase;

describe('shouldRegister()', function () {
    test('an anonymous caller cannot reach the tool at all', function () {
        /** @var TestCase $this */
        $response = AdminServer::tool(QueryMedia::class);

        // "Tool not found" rather than "denied": tools/call resolves through
        // the same filtered collection tools/list does, so a tool the caller
        // cannot register simply is not there.
        $response->assertHasErrors(['Tool [query-media] not found']);
    });

    test('a non-admin cannot reach the tool at all', function () {
        /** @var TestCase $this */
        $user = User::factory()->create(['is_admin' => false]);

        $response = AdminServer::actingAs($user)->tool(QueryMedia::class);

        $response->assertHasErrors(['Tool [query-media] not found']);
    });

    test('an admin can reach the tool', function () {
        /** @var TestCase $this */
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class);

        $response->assertOk();
    });
});

describe('handle()', function () {
    test('withholds remarks from a non-admin, even if it is reached', function () {
        /** @var TestCase $this */
        // Called directly, since going through the server would only prove
        // shouldRegister works. The point is that handle() refuses on its own
        // too, so registering this tool somewhere it does not belong leaks
        // nothing.
        Media::factory()->book()->create(['note' => 'PRIVATE-REMARK-MARKER']);
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        $response = (new QueryMedia)->handle(new Request);

        expect($response->isError())->toBeTrue()
            ->and((string) $response->content())->toBe('You are not authorized to read David\'s remarks.')
            ->and((string) $response->content())->not->toContain('PRIVATE-REMARK-MARKER');
    });

    test('returns the remark', function () {
        /** @var TestCase $this */
        Media::factory()->book()->create(['title' => 'Dune', 'note' => 'Worth the hype']);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['title' => 'Dune']);

        $response->assertOk();
        $response->assertStructuredContent(function ($json) {
            $json->where('results.0.title', 'Dune')
                ->where('results.0.remark', 'Worth the hype')
                ->etc();
        });
    });

    test('returns a null remark when David has not written one', function () {
        /** @var TestCase $this */
        Media::factory()->book()->create(['title' => 'Dune', 'note' => null]);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['title' => 'Dune']);

        $response->assertOk();
        $response->assertStructuredContent(function ($json) {
            $json->where('results.0.remark', null)->etc();
        });
    });

    test('returns the creator id, for passing to other tools', function () {
        /** @var TestCase $this */
        $creator = Creator::factory()->create(['name' => 'Frank Herbert']);
        Media::factory()->book()->create(['title' => 'Dune', 'creator_id' => $creator->id]);
        Media::factory()->book()->create(['title' => 'Beowulf', 'creator_id' => null]);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['sort' => 'title']);

        $response->assertOk();
        $response->assertStructuredContent(function ($json) use ($creator) {
            $json->where('results.0.title', 'Beowulf')
                ->where('results.0.creator_id', null)
                ->where('results.1.title', 'Dune')
                ->where('results.1.creator_id', $creator->id)
                ->etc();
        });
    });

    test('omits the additional fields by default', function () {
        /** @var TestCase $this */
        // Omitted rather than null: a null would read as "no writing" or "no
        // events", which is a different claim from "not fetched".
        $media = Media::factory()->book()->create(['title' => 'Dune', 'note' => null]);
        MediaEvent::factory()->for($media)->finished()->withComment('PRIVATE-COMMENT-MARKER')->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['title' => 'Dune']);

        $response->assertOk();
        $response->assertDontSee('PRIVATE-COMMENT-MARKER');
        $response->assertStructuredContent(
            fn ($json) => $json->has('results.0', fn ($item) => $item->missingAll(['history', 'full_text'])->etc())->etc()
        );
    });

    test('returns the event timeline when asked', function () {
        /** @var TestCase $this */
        $media = Media::factory()->book()->create(['title' => 'Dune', 'note' => null]);
        $started = MediaEvent::factory()->for($media)->started()->at(Carbon::create(2024, 1, 1))->create();
        $finished = MediaEvent::factory()->for($media)->finished()->at(Carbon::create(2024, 2, 1))
            ->withComment('Worth the hype')->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, [
            'title' => 'Dune',
            'additional_fields' => ['history'],
        ]);

        $response->assertOk();
        $response->assertStructuredContent(function ($json) use ($started, $finished) {
            $json->where('results.0.history.0.event_id', $started->id)
                ->where('results.0.history.0.type', 'started')
                ->where('results.0.history.1.event_id', $finished->id)
                ->where('results.0.history.1.type', 'finished')
                ->where('results.0.history.1.comment', 'Worth the hype')
                ->etc();
        });
    });

    test('searches remarks and comments with full_text_query', function () {
        /** @var TestCase $this */
        Media::factory()->book()->create(['title' => 'A Match', 'note' => 'Utterly disappointing']);
        Media::factory()->book()->create(['title' => 'Not A Match', 'note' => 'Wonderful']);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['full_text_query' => 'disappointing']);

        $response->assertOk();
        $response->assertStructuredContent(function ($json) {
            $json->where('total', 1)
                ->where('results.0.title', 'A Match')
                ->etc();
        });
    });

    test('returns the full text when asked, without the history', function () {
        /** @var TestCase $this */
        $media = Media::factory()->book()->create(['title' => 'Dune', 'note' => 'A remark']);
        MediaEvent::factory()->for($media)->finished()->withComment('A comment')->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, [
            'title' => 'Dune',
            'additional_fields' => ['full_text'],
        ]);

        $response->assertOk();
        $response->assertStructuredContent(
            fn ($json) => $json->has('results.0', fn ($item) => $item
                ->where('full_text', fn (string $fullText) => str_contains($fullText, 'A remark') && str_contains($fullText, 'A comment'))
                ->missing('history')
                ->etc()
            )->etc()
        );
    });

    test('returns both additional fields when both are asked for', function () {
        /** @var TestCase $this */
        $media = Media::factory()->book()->create(['title' => 'Dune', 'note' => 'A remark']);
        MediaEvent::factory()->for($media)->finished()->withComment('A comment')->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, [
            'title' => 'Dune',
            'additional_fields' => ['full_text', 'history'],
        ]);

        $response->assertOk();
        $response->assertStructuredContent(
            fn ($json) => $json->has('results.0', fn ($item) => $item->hasAll(['full_text', 'history'])->etc())->etc()
        );
    });

    test('filters to the shortlist and says when each item was shortlisted', function () {
        /** @var TestCase $this */
        Media::factory()->book()->create(['title' => 'Shortlisted Book', 'shortlisted_at' => Carbon::create(2026, 12, 1)]);
        Media::factory()->book()->create(['title' => 'Other Book']);

        $response = AdminServer::actingAs(User::factory()->admin()->create())
            ->tool(QueryMedia::class, ['shortlisted' => true]);

        $response->assertStructuredContent(function ($json) {
            $json->where('total', 1)
                ->where('results.0.title', 'Shortlisted Book')
                ->where('results.0.shortlisted_at', '2026-12-01T00:00:00+00:00')
                ->etc();
        });
    });

    test('defaults to most recently shortlisted when filtering the shortlist', function () {
        /** @var TestCase $this */
        Media::factory()->book()->create(['title' => 'Shortlisted Recently', 'shortlisted_at' => Carbon::create(2026, 6, 1)]);
        Media::factory()->book()->create(['title' => 'Shortlisted Earlier', 'shortlisted_at' => Carbon::create(2026, 1, 1)]);

        $response = AdminServer::actingAs(User::factory()->admin()->create())
            ->tool(QueryMedia::class, ['shortlisted' => true]);

        $response->assertStructuredContent(function ($json) {
            $json->where('results.0.title', 'Shortlisted Recently')
                ->where('results.1.title', 'Shortlisted Earlier')
                ->etc();
        });
    });

    test('rejects an additional field it does not offer', function () {
        /** @var TestCase $this */
        // The enum is what keeps this from becoming a way to name arbitrary
        // columns of the view.
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['additional_fields' => ['creator_id']]);

        $response->assertHasErrors(['additional_fields.0']);
    });

    test('rejects additional_fields that is not a list', function () {
        /** @var TestCase $this */
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['additional_fields' => 'history']);

        $response->assertHasErrors(['additional fields']);
    });

    test('rejects a limit above the maximum', function () {
        /** @var TestCase $this */
        $admin = User::factory()->create(['is_admin' => true]);

        $response = AdminServer::actingAs($admin)->tool(QueryMedia::class, ['limit' => 101]);

        $response->assertHasErrors(['limit']);
    });
});
