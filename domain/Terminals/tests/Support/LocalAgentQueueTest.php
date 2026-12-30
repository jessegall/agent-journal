<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Contracts\TerminalProcessQueue;
use Domain\Terminals\Support\LocalAgentQueue;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LocalAgentQueue::class)]
final class LocalAgentQueueTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;

    public function test_agents_that_start_together_are_looked_up_at_once(): void
    {
        $parent = $this->startedParent();
        $queue = $this->app->make(LocalAgentQueue::class);

        $queriesOf = fn (): int => count($this->queriesOn('driver_runs', static function () use ($parent, $queue): void {
            $queue->sendAgainWhenLost($parent->agent_actor_id);
        }));

        $this->dispatchedBy($parent, role: 'Ada');

        $forOne = $queriesOf();

        $this->dispatchedBy($parent, role: 'Ben');
        $this->dispatchedBy($parent, role: 'Cas');

        $this->assertSame(1, $forOne);
        $this->assertSame($forOne, $queriesOf());
        $competed = false;
        $second = [];
        DB::listen(static function (QueryExecuted $query) use ($queue, $parent, &$competed, &$second): void {
            if ($competed || ! str_starts_with($query->sql, 'update "waiting_agents"')) {
                return;
            }

            $competed = true;
            $second = $queue->take($parent->agent_actor_id);
        });

        $take = fn () => $this->assertCount(3, $queue->take($parent->agent_actor_id));
        $claims = $this->queriesOn('waiting_agents', $take);

        $this->assertCount(3, $claims, implode("\n", $claims));
        $this->assertTrue($competed);
        $this->assertSame([], $second);
    }

    public function test_the_command_that_starts_agents_keeps_the_ordinary_place_so_no_hook_of_theirs_gives_way(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, role: 'Ada');

        $work = $this->app->make(TerminalProcessQueue::class)->take($parent->driver_run_id, [], []);

        $this->assertCount(1, $work->starts);
        $this->assertTrue($work->starts[0]->keepsPlace);
    }

    public function test_agents_that_start_together_take_one_command_of_the_terminal(): void
    {
        $parent = $this->startedParent();
        $queue = $this->app->make(LocalAgentQueue::class);

        $dispatch = fn (string ...$roles) => array_map(
            fn (string $role) => $this->dispatchedBy($parent, role: $role),
            $roles,
        );

        $dispatch('Ada', 'Ben', 'Cas');

        $this->assertDatabaseCount('terminal_process_work', 1);
        $this->assertCount(3, $queue->take($parent->agent_actor_id));
        $this->assertSame([], $queue->take($parent->agent_actor_id));

        // The command that took the first ones is gone, so the next one needs another.
        $dispatch('Dan');

        $this->assertDatabaseCount('terminal_process_work', 2);

        // One whose command never came in time brings nobody along.
        $this->travel(1)->minutes();

        $dispatch('Eve');

        $this->assertDatabaseCount('terminal_process_work', 3);
        $this->assertCount(2, $queue->take($parent->agent_actor_id));
    }
}
