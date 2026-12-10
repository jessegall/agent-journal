<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Events\OutputReadAcknowledged;
use App\Deprecated\Processes\Events\ProcessOutputMoved;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\OutputState;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\States\StateBuilder;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The output state on the real engine: it waits on nothing while its run goes on, notifies its agent of each
 * result revision, a correction included, until the agent reads the output, and then finishes.
 */
#[TestsState(OutputState::class)]
final class OutputStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'process_outputs', 'process_runs', 'shell_receipts'];

    private string $runId;

    private int $number;

    protected function setUp(): void
    {
        parent::setUp();

        $run = $this->journal->owner()->agent('Writer')->actAs('Writer')->createProcessRun('Read', 'cat composer.json');
        $this->runId = $run->id;
        $this->number = $run->createProcessOutput()->number;
    }

    public function test_a_result_waits_on_its_agent_until_the_agent_reads_the_output(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(new ProcessOutputMoved($this->runId, $this->number), fn (StateAssert $state) => $state
                    ->where('number', $this->number)
                    ->where('revision', 0))
                ->event(
                    new RunOutcomeRecorded($this->runId, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                    fn (StateAssert $state) => $state->where('revision', 1)->where('readRevision', 0),
                )
                ->event(new OutputReadAcknowledged($this->runId, 1), fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_correction_before_the_read_is_notified_as_its_revision(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(
                    new RunOutcomeRecorded($this->runId, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                    fn (StateAssert $state) => $state->where('revision', 1),
                )
                ->event(
                    new RunOutcomeRecorded($this->runId, 'attempt-1', RunLogicalResult::Failed, true, 2),
                    fn (StateAssert $state) => $state->where('revision', 2)->where('result', 'failed'),
                ));
    }

    public function test_a_read_that_arrives_before_its_result_does_not_wake_the_agent_again(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(
                    new OutputReadAcknowledged($this->runId, 1),
                    fn (StateAssert $state) => $state->where('readRevision', 1),
                )
                ->event(
                    new RunOutcomeRecorded($this->runId, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                    fn (StateAssert $state) => $state->where('revision', 1)->isFinished(),
                ));
    }

    public function test_another_runs_facts_leave_it_waiting_on_nothing(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output->event(
                new RunOutcomeRecorded('run-2', 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                fn (StateAssert $state) => $state->where('revision', 0),
            ));
    }

    private function outputState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new OutputStart($this->runId, $this->journal->agentCalled('Writer')->id, $this->number),
        );
    }
}
