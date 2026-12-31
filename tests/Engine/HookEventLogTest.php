<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\WorkerShare;
use App\Engine\Sessions\HookEventLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookEventLog::class)]
final class HookEventLogTest extends EngineTestCase
{
    private const string RUN_ID = '01mas000000000000000000001';

    private const string LATER_RUN_ID = '01mas000000000000000000002';

    public function test_the_hooks_of_an_actor_wait_in_the_order_they_came_until_they_are_handled(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $first = self::eventOf('mvn verify');
        $second = self::eventOf('go test ./...');

        $this->seedHookEvent(self::actorId(1), $first);
        $this->seedHookEvent(self::actorId(2), self::eventOf('npm test'));
        $this->seedHookEvent(self::actorId(1), $second);

        $this->assertEquals([$first, $second], $log->waitingFor(self::actorId(1), 10));
        $this->assertEquals([$first], $log->waitingFor(self::actorId(1), 1));
        $this->assertSame([self::actorId(1), self::actorId(2)], $log->waitingActorIds());

        $log->forget([$first]);

        $this->assertEquals([$second], $log->waitingFor(self::actorId(1), 10));
        $this->assertSame([self::actorId(2), self::actorId(1)], $log->waitingActorIds());
    }

    public function test_every_actor_falls_to_the_share_of_one_worker(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $actorIds = array_map(self::actorId(...), range(1, 12));

        foreach ($actorIds as $actorId) {
            $this->seedHookEvent($actorId, self::eventOf('cargo test'));
        }

        $shares = array_map(static fn (int $place): WorkerShare => new WorkerShare($place, workers: 3), range(0, 2));
        $found = array_map($log->waitingActorIds(...), $shares);

        $this->assertNotContains([], $found);
        $this->assertEqualsCanonicalizing($actorIds, array_merge(...$found));
    }

    public function test_the_hooks_of_a_later_run_wait_until_those_of_the_first_are_handled(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $first = self::eventOf('mvn verify');
        $later = self::eventOf('go test ./...', self::LATER_RUN_ID);

        $this->seedHookEvent(self::actorId(1), $first);
        $this->seedHookEvent(self::actorId(1), $later);

        $this->assertEquals([$first], $log->waitingFor(self::actorId(1), 10));

        $log->forget([$first]);

        $this->assertEquals([$later], $log->waitingFor(self::actorId(1), 10));
    }

    public function test_only_an_old_hook_that_was_set_aside_is_let_go(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $waiting = self::eventOf('mvn verify');

        $this->seedHookEvent(self::actorId(1), $waiting);
        $this->seedHookEvent(self::actorId(2), self::eventOf('npm test'));

        foreach (range(1, 3) as $ignored) {
            $log->countFailure(self::actorId(2));
        }

        $log->deleteOld();

        $this->assertDatabaseCount('hook_events', 2);

        $this->travel(8)->days();

        $log->deleteOld();

        $this->assertDatabaseCount('hook_events', 1);
        $this->assertEquals([$waiting], $log->waitingFor(self::actorId(1), 10));
    }

    public function test_a_hook_that_was_set_aside_is_tried_ten_minutes_later_and_once_more_after_an_hour(): void
    {
        $this->freezeTime();

        $log = $this->app->make(HookEventLog::class);
        $failing = self::eventOf('mvn verify');
        $newer = self::eventOf('npm test');

        $this->seedHookEvent(self::actorId(1), $failing);

        foreach (range(1, 3) as $ignored) {
            $log->countFailure(self::actorId(1));
        }

        $this->seedHookEvent(self::actorId(1), $newer);

        $this->assertEquals([$newer], $log->waitingFor(self::actorId(1), 10));

        $log->forget([$newer]);

        $this->travel(9)->minutes();

        $log->reopenDue();

        $this->assertSame([], $log->waitingFor(self::actorId(1), 10));

        $this->travel(1)->minutes();

        $log->reopenDue();

        $this->assertEquals([$failing], $log->waitingFor(self::actorId(1), 10));

        $log->countFailure(self::actorId(1));

        $this->assertSame([], $log->waitingFor(self::actorId(1), 10));
        $this->assertSame(0, $log->countSetAsideForGood());

        $this->travel(59)->minutes();

        $log->reopenDue();

        $this->assertSame([], $log->waitingFor(self::actorId(1), 10));

        $this->travel(1)->minutes();

        $log->reopenDue();

        $this->assertEquals([$failing], $log->waitingFor(self::actorId(1), 10));

        $log->countFailure(self::actorId(1));

        $this->travel(2)->hours();

        $log->reopenDue();

        $this->assertSame([], $log->waitingFor(self::actorId(1), 10));
        $this->assertSame(1, $log->countSetAsideForGood());
    }

    public function test_the_keys_of_the_refusals_an_agent_was_shown_come_with_its_hook(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $hook = File::json(base_path('tests/Fixtures/Hooks/queued-events.json'))['hook'];

        $payload = json_encode([
            ...$hook,
            'refusalKeys' => ['skill-1'],
        ], JSON_THROW_ON_ERROR);

        $this->seedHookPayload(self::actorId(1), 'hook-1', self::RUN_ID, $payload);

        [$waiting] = $log->waitingFor(self::actorId(1), 1);

        $this->assertSame(['skill-1'], $waiting->refusalKeys);
    }

    public function test_a_waiting_hook_and_report_are_read_as_rust_writes_them(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $path = base_path('tests/Fixtures/Hooks/queued-events.json');
        $fixtures = File::json($path);
        $hookPayload = json_encode($fixtures['hook'], JSON_THROW_ON_ERROR);
        $reportPayload = json_encode($fixtures['report'], JSON_THROW_ON_ERROR);

        $this->seedHookPayload(self::actorId(1), 'hook-1', self::RUN_ID, $hookPayload);
        $this->seedHookPayload(self::actorId(1), 'hook-2', self::RUN_ID, $reportPayload);

        [$hook, $report] = $log->waitingFor(self::actorId(1), 2);

        $this->assertSame($fixtures['hook']['call'], $hook->payload);
        $this->assertSame(HookDecision::Neutral, $hook->response->decision);
        $this->assertSame($fixtures['hook']['response']['shellCommand'], $hook->response->shellCommand->get());
        $this->assertSame($fixtures['hook']['response']['context'], $hook->response->context->get());
        $this->assertSame(['text-1'], $hook->textKeys);

        $segmentIds = array_column($hook->segments, 'id');

        $this->assertSame(['01MAS000000000000000000001', '01MAS000000000000000000002'], $segmentIds);
        $this->assertSame(['ls -la src', 'cat go.mod'], array_column($hook->segments, 'text'));
        $this->assertSame('ls -la src && cat go.mod', $hook->line->get()->source);
        $this->assertTrue($hook->line->get()->isReadOnly);
        $this->assertSame(1000, $hook->wait->get()->cameAt);
        $this->assertSame(12, $hook->wait->get()->milliseconds);

        $this->assertSame(['01JSEGMENT'], $report->report->get()->segmentIds());

        $part = $report->report->get()->runs[0];

        $this->assertSame(1.5, $part->startedAt);
        $this->assertSame(2.25, $part->stoppedAt->get());
        $this->assertSame(0, $part->exitCode);
    }

    /**
     * The id of the actor with the number, as long as every id is.
     */
    private static function actorId(int $number): string
    {
        return sprintf('01mas%021d', $number);
    }

    /**
     * A shell command that was refused, with one text the agent got.
     */
    private static function eventOf(string $command, string $runId = self::RUN_ID): HookEvent
    {
        return new HookEvent(
            (string) Str::ulid(),
            $runId,
            [
                'hook_event_name' => 'PreToolUse',
                'tool_input' => ['command' => $command],
            ],
            new HookResponse(HookDecision::Deny, new Some('Start it as a process.')),
            ['message:1@2'],
        );
    }
}
