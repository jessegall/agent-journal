<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Deprecated\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\StartPayloads\StopHoldStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\StopHoldState;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The owner releases an exact hold of an agent's running session; an agent with no running session is refused.
 */
#[TestsCommand(ReleaseStopHoldCommand::class)]
final class ReleaseStopHoldTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_the_named_hold_ends(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $hold = $this->app->make(StateBuilder::class)->makeAs(StopHoldState::class, new StopHoldStart(
            new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id),
            'hold-1',
        ));

        $this->journal->pushState('Writer', $hold);
        $this->journal->asOwner(new ReleaseStopHoldCommand($writer->id, 'hold-1'));

        $this->journal->stateOn('Writer', $hold, fn (StateHandle $state) => $state
            ->steps([], fn (StateAssert $held) => $held->isFinished()));
    }

    public function test_an_agent_with_no_running_session_is_refused(): void
    {
        $this->journal->owner()->idleAgent('Writer');

        $this->expectException(StartRefused::class);

        $this->journal->asOwner(new ReleaseStopHoldCommand($this->journal->agentCalled('Writer')->id, 'hold-1'));
    }
}
