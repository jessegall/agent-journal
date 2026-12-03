<?php

declare(strict_types=1);

namespace Tests\States;

use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use App\States\StartPayloads\OutputStart;
use App\States\StartPayloads\SessionStart;
use App\States\ToolWorkRootState;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A numbered output of an agent's run puts its state on that agent's stack, so the agent is notified of its result.
 */
#[TestsState(ToolWorkRootState::class)]
final class ToolWorkRootStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'process_outputs', 'process_runs'];

    public function test_the_agent_that_runs_it_gets_the_output_state(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $output = ProcessOutput::create($run);
        $target = $this->journal->sessionCalled('Runner')->target;
        $root = new ToolWorkRootState(new SessionStart($target));
        $work = $this->outputState($run, $output->number);
        $moved = new ProcessOutputMoved($run->id, $output->number);

        $this->journal->stateOn('Runner', $root, fn (StateHandle $state) => $state
            ->event($moved, fn (StateAssert $stack) => $stack->pushed($work)));
    }

    private function outputState(ProcessRun $run, int $number): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($run->id, $this->journal->agentCalled('Runner')->id, $number),
        );
    }
}
