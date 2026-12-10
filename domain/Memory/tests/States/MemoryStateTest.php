<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Agents\Dtos\AgentText;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Domain\Memory\Support\States\MemoryState;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * The memory state on the real engine, right above the root: it notifies the agent its memories at the very first
 * session start and again after each compaction.
 */
#[TestsState(MemoryState::class)]
final class MemoryStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'agent_stacks',
        'shell_receipts',
        'memories',
    ];

    private const string MEMORY = 'The-release-waits-for-the-owner';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Keeper', 'read-only-subagent');
        $this->journal->fixtures(MemoryFixtureBuilder::class)->memory('Release', 'Keeper', self::MEMORY, 9);
    }

    public function test_the_memories_are_notified_at_the_first_start_and_after_each_compaction(): void
    {
        $reminder = AgentText::of('memory.reminder', ['text' => self::MEMORY]);

        $this->journal->stateOn('Keeper', $this->memoryState(), fn (StateHandle $memories) => $memories
            ->sessionStarted(fn (StateAssert $state) => $state->notifies($reminder)->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->notifies($reminder)->isLive()));
    }

    public function test_a_compaction_fades_the_memories_once_however_often_it_is_reported(): void
    {
        $this->journal->stateOn('Keeper', $this->memoryState(), fn (StateHandle $memories) => $memories
            ->contextCompacted(fn (StateAssert $state) => $state->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->isLive()));

        $this->journal->fixtures(MemoryFixtureBuilder::class)->assertRevision('Release', 2, 8, self::MEMORY);
    }

    private function memoryState(): AgentState
    {
        $keeper = new StackTarget($this->journal->agentCalled('Keeper')->id, $this->journal->sessionOf('Keeper')->id);

        return $this->app->make(StateBuilder::class)->makeAs(MemoryState::class, new SessionStart($keeper));
    }
}
