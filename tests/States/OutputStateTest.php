<?php

declare(strict_types=1);

namespace Tests\States;

use App\Processes\Enums\RunLogicalResult;
use App\Processes\Events\OutputReadAcknowledged;
use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Events\RunOutcomeRecorded;
use App\States\AgentState;
use App\States\OutputState;
use App\States\StartPayloads\OutputStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The output state on the real engine: it waits on nothing while its run goes on, notifies its agent of each
 * result revision, a correction included, until the agent reads the output, and then finishes.
 */
#[TestsState(OutputState::class)]
final class OutputStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string RUN = 'run-1';

    private const int NUMBER = 7;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_a_result_waits_on_its_agent_until_the_agent_reads_the_output(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(new ProcessOutputMoved(self::RUN, self::NUMBER), fn (StateAssert $state) => $state
                    ->where('number', self::NUMBER)
                    ->where('revision', 0))
                ->event(
                    new RunOutcomeRecorded(self::RUN, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                    fn (StateAssert $state) => $state->where('revision', 1)->where('readRevision', 0),
                )
                ->event(new OutputReadAcknowledged(self::RUN, 1), fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_correction_before_the_read_is_told_as_its_own_revision(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(
                    new RunOutcomeRecorded(self::RUN, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
                    fn (StateAssert $state) => $state->where('revision', 1),
                )
                ->event(
                    new RunOutcomeRecorded(self::RUN, 'attempt-1', RunLogicalResult::Failed, true, 2),
                    fn (StateAssert $state) => $state->where('revision', 2)->where('result', 'failed'),
                ));
    }

    public function test_a_read_that_arrives_before_its_result_does_not_wake_the_agent_again(): void
    {
        $this->journal
            ->pushState('Writer', $this->outputState())
            ->stateOn('Writer', $this->outputState(), fn (StateHandle $output) => $output
                ->event(new OutputReadAcknowledged(self::RUN, 1), fn (StateAssert $state) => $state->where('readRevision', 1))
                ->event(
                    new RunOutcomeRecorded(self::RUN, 'attempt-1', RunLogicalResult::Succeeded, false, 1),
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
            new OutputStart(self::RUN, $this->journal->agentCalled('Writer')->id, self::NUMBER),
        );
    }
}
