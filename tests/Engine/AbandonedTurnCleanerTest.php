<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Sessions\AbandonedTurnCleaner;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(AbandonedTurnCleaner::class)]
final class AbandonedTurnCleanerTest extends AgentContainerTestCase
{
    public function test_a_turn_whose_worker_is_gone_ends_with_the_agents_container(): void
    {
        $this->workingAgent();

        $runId = DriverRun::query()->firstOrFail()->id;

        $this->travel(1)->minutes();
        $this->endAbandonedTurns();

        $this->assertTrue($this->isEnded($runId));
        $this->assertTrue(DriverRun::query()->findOrFail($runId)->is_to_go_on);
        $this->assertSame(['container-1'], $this->docker->removedContainers);
    }

    public function test_a_turn_of_an_agent_on_the_users_machine_ends_without_touching_a_container(): void
    {
        $runId = $this->openRun(DriverRunType::Turn, TerminalDriver::class);

        $this->travel(1)->minutes();
        $this->endAbandonedTurns();

        $this->assertTrue($this->isEnded($runId));
        $this->assertSame([], $this->docker->removedContainers);
    }

    public function test_a_turn_a_worker_still_runs_goes_on(): void
    {
        config(['database.connections.worker' => config('database.connections.'.config('database.default'))]);

        $runId = $this->openRun(DriverRunType::Turn);
        $lock = new TurnLock(DB::connection('worker'));

        $lock->hasTaken(DriverRun::query()->findOrFail($runId)->actor_id);

        $this->travel(1)->minutes();

        $this->endAbandonedTurns();

        $lock->release(DriverRun::query()->findOrFail($runId)->actor_id);

        $this->assertFalse($this->isEnded($runId));
    }

    public function test_the_clean_up_leaves_the_agents_turn_lock_free_for_the_next_turn(): void
    {
        config(['database.connections.worker' => config('database.connections.'.config('database.default'))]);

        $runId = $this->openRun(DriverRunType::Turn, TerminalDriver::class);
        $actorId = DriverRun::query()->findOrFail($runId)->actor_id;

        $this->travel(1)->minutes();
        $this->endAbandonedTurns();

        $this->assertTrue($this->isEnded($runId));
        $this->assertFalse(new TurnLock(DB::connection('worker'))->isTaken($actorId));
    }

    public function test_a_run_ended_twice_says_it_ended_once(): void
    {
        $runId = $this->openRun(DriverRunType::Turn, TerminalDriver::class);
        $ends = 0;
        Event::listen(DriverRunEnded::class, static function () use (&$ends): void {
            $ends++;
        });

        $this->dispatch(new EndDriverRunCommand($runId));
        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame(1, $ends);
    }

    public function test_a_turn_that_just_started_and_a_driver_in_a_terminal_are_left_alone(): void
    {
        $terminalId = $this->openRun(DriverRunType::Terminal);

        $this->travel(1)->minutes();

        $turnId = $this->openRun(DriverRunType::Turn);

        $this->endAbandonedTurns();

        $this->assertFalse($this->isEnded($terminalId));
        $this->assertFalse($this->isEnded($turnId));
        $this->assertDatabaseMissing('driver_runs', ['is_to_go_on' => true]);
    }

    /**
     * @param  DriverRunType  $type
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private function openRun(DriverRunType $type, string $driver = StreamJsonDriver::class): string
    {
        $tokenHash = DriverRun::hashOf(uniqid());
        $command = new CreateDriverRunCommand($this->newActor()->actorId(), 'chat', $tokenHash, $driver, $type, workingFolder: None::create());

        return $this->dispatch($command)->id;
    }

    /**
     * @return void
     */
    private function endAbandonedTurns(): void
    {
        $this->app->make(AbandonedTurnCleaner::class)();
    }

    /**
     * @param  string  $runId
     * @return bool
     */
    private function isEnded(string $runId): bool
    {
        return DriverRun::query()->findOrFail($runId)->is_ended;
    }
}
