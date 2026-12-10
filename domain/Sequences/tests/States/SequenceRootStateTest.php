<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\States;

use App\Deprecated\States\Contracts\StateBuilder;
use Domain\Sequences\Support\States\SequenceRootState;
use Domain\Sequences\Support\States\StartPayloads\SequenceRunStart;
use Domain\Sequences\Tests\Fixtures\SequenceFixtureBuilder;
use Domain\Sequences\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A started run goes on its agent's stack, and attaching it again keeps the one frame.
 */
#[TestsState(SequenceRootState::class)]
final class SequenceRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['sequence_runs', 'agent_stacks', 'shell_receipts'];

    private const string RUN = 'Close a task';

    public function test_the_run_is_on_the_stack_once(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');
        $runs = $this->journal->fixtures(SequenceFixtureBuilder::class)->run(self::RUN, ['Read the brief.'])
            ->startRun(self::RUN, 'Writer');
        $run = $runs->runCalled(self::RUN);

        $following = $this->app->make(StateBuilder::class)->make(new SequenceRunStart($run));
        $this->journal->stateOn('Writer', $following, fn (StateHandle $state) => $state);
    }
}
