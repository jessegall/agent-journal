<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\AttachOutputWork\AttachOutputWorkCommand;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use App\States\StartPayloads\OutputStart;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A numbered output of an agent's run puts its state on that agent's stack, so the agent is notified of its result.
 */
#[TestsCommand(AttachOutputWorkCommand::class)]
final class AttachOutputWorkTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_agent_that_runs_it_gets_the_output_state(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $number = ProcessOutput::create($run)->number;

        $this->journal->asSystem(new AttachOutputWorkCommand($run->id, $number));

        $this->journal->stateOn('Runner', $this->outputState($run, $number), fn (StateHandle $output) => $output);
    }

    private function outputState(ProcessRun $run, int $number): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($run->id, $this->journal->agentCalled('Runner')->id, $number),
        );
    }
}
