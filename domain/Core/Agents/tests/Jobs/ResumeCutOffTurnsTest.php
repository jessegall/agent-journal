<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Jobs\ResumeCutOffTurn;
use Domain\Core\Agents\Jobs\ResumeCutOffTurns;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeCutOffTurns::class)]
final class ResumeCutOffTurnsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_each_agent_that_was_cut_off_goes_on_in_the_order_of_their_turns(): void
    {
        $first = $this->workInRun($this->agentActor(), 'first');
        $second = $this->workInRun($this->agentActor(), 'second');

        $this->cutOff($second);
        $this->cutOff($first);

        $this->assertSame([$first->id, $second->id], $this->resumedRunIds());
    }

    public function test_a_turn_that_ended_well_and_a_driver_in_a_terminal_are_left_alone(): void
    {
        $this->dispatch(new EndDriverRunCommand($this->workInRun($this->agentActor(), 'chat')->id));

        $this->dispatch(new CreateDriverRunCommand(
            $this->agentActor()->actorId(),
            'terminal',
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ));

        $this->assertSame([], $this->resumedRunIds());
    }

    public function test_an_agent_that_works_on_something_else_waits_for_the_next_look(): void
    {
        $run = $this->workInRun($this->agentActor(), 'chat');
        $worker = new TurnLock(DB::connectUsing('worker', config()->array('database.connections.pgsql')));

        $this->cutOff($run);

        $this->assertTrue($worker->hasTaken($run->actor_id));

        $whileBusy = $this->resumedRunIds();

        $worker->release($run->actor_id);

        $this->assertSame([], $whileBusy);
        $this->assertSame([$run->id], $this->resumedRunIds());
    }

    public function test_whether_an_agent_works_is_one_question_to_the_database(): void
    {
        foreach (['first', 'second', 'third'] as $chat) {
            $this->cutOff($this->workInRun($this->agentActor(), $chat));
        }

        $asked = $this->tablesAskedBy(fn (): array => $this->resumedRunIds());

        $this->assertCount(3, preg_grep('/advisory/', $asked));
    }

    public function test_a_turn_that_waits_for_a_place_stands_in_the_line_once(): void
    {
        $this->cutOff($this->workInRun($this->agentActor(), 'first'));
        $this->cutOff($this->workInRun($this->agentActor(), 'second'));

        Queue::fake([ResumeCutOffTurn::class]);

        foreach (range(1, 3) as $look) {
            $this->app->call([new ResumeCutOffTurns(), 'handle']);
        }

        Queue::assertPushed(ResumeCutOffTurn::class, 2);
    }

    public function test_a_look_stops_once_it_found_twelve_free_agents(): void
    {
        foreach (range(1, 14) as $number) {
            $this->cutOff($this->workInRun($this->agentActor(), "chat-{$number}"));
        }

        DB::enableQueryLog();

        $this->assertCount(12, $this->resumedRunIds());

        $tries = array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_contains($query, 'pg_try_advisory_lock'),
        );

        $this->assertCount(12, $tries);
    }

    /**
     * Cuts the run off in its turn.
     */
    private function cutOff(DriverRun $run): void
    {
        $this->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));
    }

    /**
     * The runs whose agents one look puts in line, the first at the front.
     *
     * @return list<string>
     */
    private function resumedRunIds(): array
    {
        Queue::fake([ResumeCutOffTurn::class]);

        $this->app->call([new ResumeCutOffTurns(), 'handle']);

        return Queue::pushed(ResumeCutOffTurn::class)->pluck('runId')->values()->all();
    }
}
