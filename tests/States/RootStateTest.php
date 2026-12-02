<?php

declare(strict_types=1);

namespace Tests\States;

use App\States\AgentState;
use App\States\RootState;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\Values\StackTarget;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * The root state on the real engine: at the bottom of every stack, it gives the agent the journal's guide at each
 * session start and again after each compaction, and never finishes.
 */
#[TestsState(RootState::class)]
final class RootStateTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string GUIDE = 'core.root.guide';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer');
    }

    public function test_the_guide_is_told_at_the_session_start_and_again_after_each_compaction(): void
    {
        $this->journal->stateOn('Writer', $this->rootState(), fn (StateHandle $root) => $root
            ->sessionStarted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies(self::GUIDE)->isLive()));
    }

    private function rootState(): AgentState
    {
        $writer = $this->journal->agentCalled('Writer');
        $target = new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id);

        return $this->app->make(StateBuilder::class)->makeAs(RootState::class, new SessionStart($target));
    }
}
