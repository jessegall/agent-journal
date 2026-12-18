<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Options\None;
use App\Engine\Sessions\AbandonedTurnCleaner;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnLock;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Support\Facades\DB;
use Tests\Drivers\AgentContainerTestCase;

#[EngineTest(AbandonedTurnCleaner::class)]
final class AbandonedTurnCleanerTest extends AgentContainerTestCase
{
    public function test_a_turn_whose_worker_is_gone_ends_with_the_agents_container(): void
    {
        $this->workingAgent();

        $runId = DriverRun::query()->firstOrFail()->id;

        $this->travel(1)->minutes();
        $this->endAbandonedTurns();

        $this->assertTrue($this->isEnded($runId));
        $this->assertSame(['container-1'], $this->docker->removedContainers);
    }

    public function test_a_turn_of_an_agent_on_the_users_machine_ends_without_touching_a_container(): void
    {
        $this->mock(ProgramLauncher::class)->shouldNotReceive('stopAgentContainer');

        $runId = $this->openRun(DriverRunType::Turn, TerminalDriver::class);

        $this->travel(1)->minutes();
        $this->endAbandonedTurns();

        $this->assertTrue($this->isEnded($runId));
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

    public function test_a_turn_that_just_started_and_a_program_in_a_terminal_are_left_alone(): void
    {
        $terminalId = $this->openRun(DriverRunType::Terminal);

        $this->travel(1)->minutes();

        $turnId = $this->openRun(DriverRunType::Turn);

        $this->endAbandonedTurns();

        $this->assertFalse($this->isEnded($terminalId));
        $this->assertFalse($this->isEnded($turnId));
    }

    /**
     * @param  DriverRunType  $type
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private function openRun(DriverRunType $type, string $driver = StreamJsonDriver::class): string
    {
        $tokenHash = DriverRun::hashOf(uniqid());
        $command = new CreateDriverRunCommand($this->newActor()->getKey(), 'chat', $tokenHash, $driver, $type, workingFolder: None::create());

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
