<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\WorkerShare;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Shell\Contracts\ShellLineReader;
use Illuminate\Support\Facades\DB;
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

        $log->add('actor-1', $first);
        $log->add('actor-2', self::eventOf('npm test'));
        $log->add('actor-1', $second);

        $this->assertEquals([$first, $second], $log->waitingFor('actor-1', 10));
        $this->assertEquals([$first], $log->waitingFor('actor-1', 1));
        $this->assertSame(['actor-1', 'actor-2'], $log->waitingActorIds());

        $log->forget([$first]);

        $this->assertEquals([$second], $log->waitingFor('actor-1', 10));
        $this->assertSame(['actor-2', 'actor-1'], $log->waitingActorIds());
    }

    public function test_every_actor_falls_to_the_share_of_one_worker(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $actorIds = array_map(static fn (int $number): string => "actor-{$number}", range(1, 12));

        foreach ($actorIds as $actorId) {
            $log->add($actorId, self::eventOf('cargo test'));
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

        $log->add('actor-1', $first);
        $log->add('actor-1', $later);

        $this->assertEquals([$first], $log->waitingFor('actor-1', 10));

        $log->forget([$first]);

        $this->assertEquals([$later], $log->waitingFor('actor-1', 10));
    }

    public function test_only_an_old_hook_that_was_set_aside_is_let_go(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $waiting = self::eventOf('mvn verify');

        $log->add('actor-1', $waiting);
        $log->add('actor-2', self::eventOf('npm test'));

        foreach (range(1, 3) as $ignored) {
            $log->countFailure('actor-2');
        }

        $log->deleteOld();

        $this->assertDatabaseCount('hook_events', 2);

        $this->travel(8)->days();

        $log->deleteOld();

        $this->assertDatabaseCount('hook_events', 1);
        $this->assertEquals([$waiting], $log->waitingFor('actor-1', 10));
    }

    public function test_the_shell_line_of_a_hook_comes_back_as_it_was_read(): void
    {
        $log = $this->app->make(HookEventLog::class);
        $command = "sudo docker exec web sh -s \"\$1\" 2>> out.txt <<'END'\nls\nEND\n";
        $line = $this->app->make(ShellLineReader::class)->read($command);

        $log->add('actor-1', new HookEvent('hook-1', 'run-1', [], HookResponse::neutral(), line: new Some($line)));

        $this->assertEquals(new Some($line), $log->waitingFor('actor-1', 1)[0]->line);
    }

    public function test_what_a_hook_holds_cannot_be_read_in_the_table(): void
    {
        $this->app->make(HookEventLog::class)->add('actor-1', self::eventOf('echo a-secret-word'));

        $this->assertStringNotContainsString('a-secret-word', (string) DB::table('hook_events')->value('payload'));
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
            new HookResponse(HookDecision::Deny, new Some('Start it as a process.'), isReadOnly: true),
            ['message:1@2'],
        );
    }
}
