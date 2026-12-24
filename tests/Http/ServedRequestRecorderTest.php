<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Health\TerminalRequestCounter;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Http\Middleware\ServedRequestRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ServedRequestRecorder::class)]
final class ServedRequestRecorderTest extends EngineTestCase
{
    public function test_a_request_to_a_page_is_recorded_with_its_method_path_status_and_duration(): void
    {
        $actor = $this->actor();

        $this->get(route('setup.accounts'))->assertOk();

        $this->assertDatabaseCount('request_log_entries', 1);

        $this->assertDatabaseHas('request_log_entries', [
            'method' => 'GET',
            'path' => '/setup/accounts',
            'status' => 200,
            'actor_id' => $actor->actorId(),
        ]);

        $this->assertGreaterThanOrEqual(0, RequestLogEntry::query()->firstOrFail()->duration_ms);
    }

    public function test_what_was_sent_and_what_came_back_is_recorded_without_its_secrets(): void
    {
        $this->actor();

        $this->get(route('setup.accounts', [
            'search' => 'work',
            'token' => 'fake-token',
        ]), ['Accept-Language' => 'nl']);

        $entry = RequestLogEntry::query()->sole();

        $this->assertStringContainsString('work', $entry->request_body->get());
        $this->assertStringContainsString('accept-language', $entry->request_headers->get());
        $this->assertTrue($entry->response_headers->isDefined());
        $this->assertStringNotContainsString('fake-token', $entry->toJson());
    }

    public function test_a_request_without_an_actor_is_recorded_without_one(): void
    {
        $this->get('/login');

        $entry = RequestLogEntry::query()->newestFirst()->firstOrFail();

        $this->assertTrue($entry->actor_id->isEmpty());
    }

    public function test_a_call_of_a_journal_tool_is_recorded_with_the_name_of_the_tool(): void
    {
        $this->actor();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'tasks_index',
                'arguments' => [],
            ],
        ]);

        $this->assertSame('/mcp#tasks_index', RequestLogEntry::query()->newestFirst()->firstOrFail()->path);
    }

    public function test_the_health_route_is_not_recorded(): void
    {
        $this->get('/up');

        $this->assertDatabaseCount('request_log_entries', 0);
    }

    public function test_a_request_to_a_sensitive_route_or_to_no_route_is_not_recorded(): void
    {
        $this->withExceptionHandling();

        $this->post(route('integrations.imports.credentials'));
        $this->get('/no-page-lives-here');

        $this->assertDatabaseCount('request_log_entries', 0);
    }

    public function test_a_quick_empty_answer_to_a_machine_poll_is_left_out_and_a_failed_or_slow_one_is_kept(): void
    {
        Route::middleware('web')->post('hooks/journal/a-poll', static fn () => response()->noContent());
        Route::middleware('web')->post('hooks/journal/a-failing-poll', static fn () => response('', 503));
        Route::middleware('web')->post('a-page', static fn () => response()->noContent());

        $this->post('hooks/journal/a-poll');
        $this->post('hooks/journal/a-failing-poll');
        $this->post('a-page');

        $paths = RequestLogEntry::query()->pluck('path')->sort()->values()->all();

        $this->assertSame(['/a-page', '/hooks/journal/a-failing-poll'], $paths);
    }

    public function test_how_long_a_terminal_waits_is_counted_unless_it_waits_for_work(): void
    {
        $this->travelTo('2026-12-24 01:00:10');

        Route::middleware('web')->post('hooks/journal/a-step', self::slowReply(...));
        Route::middleware('web')->post('a-page', self::slowReply(...));

        $this->post('a-page');

        $counter = $this->app->make(TerminalRequestCounter::class);

        $this->travel(1)->minutes();
        $this->assertSame(0.0, $counter->secondsPerReply());

        $this->post('hooks/journal/a-step');
        $this->travel(1)->minutes();
        $this->assertGreaterThan(0.0, $counter->secondsPerReply());
    }

    /**
     * An answer to a request that came in a second before.
     */
    private static function slowReply(Request $request): Response
    {
        $request->attributes->set(ServedRequestRecorder::class, microtime(true) - 1);

        return response()->noContent();
    }
}
