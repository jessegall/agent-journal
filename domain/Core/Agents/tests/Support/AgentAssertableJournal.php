<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Inboxes\Events\MessageCreated;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;

/**
 * What a journal can be asserted on for agents. An agent is at work once the journal asks for a turn of it.
 */
final class AgentAssertableJournal extends AssertableJournal
{
    /**
     * Asserts the agent was told this many times, by a message to it or a notice held for it.
     */
    public function assertAgentWasTold(Actor $agent, int $times = 1): self
    {
        $actorId = $agent->actorId();

        $messages = array_filter($this->seen->events(), static fn (object $event): bool => $event instanceof MessageCreated
            && in_array($actorId, $event->readerActorIds, true));

        $notices = array_filter($this->seen->events(), static fn (object $event): bool => $event instanceof AgentNoticeHeld
            && $event->actorId === $actorId);

        $told = count($messages) + count($notices);

        Assert::assertSame($times, $told, "The agent was told {$told} times.");

        return $this;
    }

    /**
     * Asserts the journal asked for a turn of the agent.
     */
    public function assertAgentIsAtWork(Actor $agent): self
    {
        Assert::assertContains($agent->actorId(), $this->actorsAtWork(), 'No turn of the agent was asked for.');

        return $this;
    }

    /**
     * Asserts the journal asked for no turn of an agent but these.
     */
    public function assertNobodyElseIsAtWork(Actor ...$agents): self
    {
        $expected = array_map(static fn (Actor $agent): string => $agent->actorId(), $agents);
        $others = array_diff($this->actorsAtWork(), $expected);

        Assert::assertSame([], array_values($others), 'Turns were asked for others.');

        return $this;
    }

    /**
     * The actors the journal asked a turn of.
     *
     * @return list<string>
     */
    private function actorsAtWork(): array
    {
        $actorIds = array_map(static fn (object $job): string => $job->actorId ?? '', $this->seen->turns());

        return array_values(array_unique($actorIds));
    }
}
