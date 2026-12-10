<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Memory\Support\States\MemoryReviewState;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Domain\Memory\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * The agent weighs its memories at 50, 80 and 90 percent of its context: crossing a mark notifies it once, leaves it a
 * few tools, fewer at each mark, then refuses its writes and its stop until it weighs; a jump opens only the highest
 * mark, a compaction starts the marks again, and an agent with no memories is never held.
 */
#[TestsState(MemoryReviewState::class)]
final class MemoryReviewStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'memories'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Keeper')->agent('Empty');
        $this->journal->fixtures(MemoryFixtureBuilder::class)->memory('Release', 'Keeper', 'The release waits for the owner.', 6);
    }

    public function test_crossing_half_notifies_the_agent_once_then_refuses_its_writes_until_it_weighs(): void
    {
        $notified = AgentText::of('memory.review', ['percent' => 55, 'left' => 9]);
        $this->journal->stateOn('Keeper', $this->reviewOf('Keeper'), fn (StateHandle $review) => $review
            ->steps([SessionHook::toolFinished('ls')->measured(55)], fn (StateAssert $state) => $state->notifies($notified))
            ->steps($this->toolsFinished(9), fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Gateway.php', fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->stop(fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->event($this->weighedBy('Keeper'), fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Gateway.php', fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
    }

    public function test_a_jump_past_ninety_opens_only_that_mark_with_its_two_tools(): void
    {
        $this->journal->stateOn('Keeper', $this->reviewOf('Keeper'), fn (StateHandle $review) => $review
            ->steps([SessionHook::toolFinished('ls')->measured(92)], fn (StateAssert $state) => $state
                ->notifies(AgentText::of('memory.review', ['percent' => 92, 'left' => 1])))
            ->toolFinished('ls', fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Gateway.php', fn (StateAssert $state) => $state->replies(ReplyType::Deny)));
    }

    public function test_a_compaction_starts_the_marks_again(): void
    {
        $this->journal->stateOn('Keeper', $this->reviewOf('Keeper'), fn (StateHandle $review) => $review
            ->steps([SessionHook::toolFinished('ls')->measured(60)], fn (StateAssert $state) => $state->isLive())
            ->event($this->weighedBy('Keeper'), fn (StateAssert $state) => $state->isLive())
            ->contextCompacted(fn (StateAssert $state) => $state->isLive())
            ->steps([SessionHook::toolFinished('ls')->measured(51)], fn (StateAssert $state) => $state
                ->notifies(AgentText::of('memory.review', ['percent' => 51, 'left' => 9]))));
    }

    public function test_an_agent_with_no_memories_is_never_held(): void
    {
        $this->journal->stateOn('Empty', $this->reviewOf('Empty'), fn (StateHandle $review) => $review
            ->steps([SessionHook::toolFinished('ls')->measured(95)], fn (StateAssert $state) => $state->isLive())
            ->steps($this->toolsFinished(3), fn (StateAssert $state) => $state->isLive())
            ->fileEdit('src/Gateway.php', fn (StateAssert $state) => $state->replies(ReplyType::Delegate))
            ->stop(fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
    }

    /**
     * @return list<SessionHook>
     */
    private function toolsFinished(int $count): array
    {
        return array_map(fn () => SessionHook::toolFinished('ls'), range(1, $count));
    }

    private function weighedBy(string $agent): MemoryWeighed
    {
        $agentId = $this->journal->agentCalled($agent)->id;

        return new MemoryWeighed('memory', ActorReference::forAgent($agentId), 1);
    }

    private function reviewOf(string $agent): AgentState
    {
        $target = new StackTarget($this->journal->agentCalled($agent)->id, $this->journal->sessionOf($agent)->id);

        return $this->app->make(StateBuilder::class)->makeAs(MemoryReviewState::class, new SessionStart($target));
    }
}
