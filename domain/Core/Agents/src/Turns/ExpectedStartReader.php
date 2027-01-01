<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\TurnLock;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * Reads whether an agent is about to start for the first time in a chat, before a worker takes its turn.
 */
final readonly class ExpectedStartReader
{
    public function __construct(
        private StartCauseReader $causes,
        private AgentRunnerResolver $runners,
        private WalkedAgentReader $agents,
        private TurnLock $lock,
        private DriverRunStore $runs,
        private KnownFrameReader $frames,
    ) {}

    /**
     * The start the chat shows for news that wakes the agent. None for an agent at work or stopped, for one whose brief
     * is on its way or whose place does not take the news up now, and where a start runs or failed already.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<StartObservation>
     */
    public function newsStartOf(string $actorId, string $inboxId): Option
    {
        if (! $this->takesNewStart($actorId, $inboxId)) {
            return new None();
        }

        // A turn of the journal has no step until a worker takes it, so it waits its place as a message's start does.
        $steps = [];

        foreach ($this->runners->claimingRunnerOf($actorId) as $runner) {
            if (! $runner->takesUp($actorId)) {
                return new None();
            }

            $steps = [StartStep::StartDriver];
        }

        return new Some(StartObservation::running($steps, $this->causes->causeOf($actorId, $inboxId, $steps)));
    }

    /**
     * Whether the turn the message brings the agent is its first start in a chat with its owner. False for an agent that
     * runs in a place of its own, which the journal does not start.
     */
    public function isFirstStart(string $actorId, MessageCreated $message): bool
    {
        $owner = $this->agents->agentOf($actorId)
            ->flatMap(static fn (Agent $agent): Option => $agent->owner_actor_id)
            ->filter(in_array(?, $message->memberActorIds, true));

        if ($owner->isEmpty() || AgentStart::query()->forActorId($actorId)->inInbox($message->inboxId)->exists()) {
            return false;
        }

        return $this->causes->causeOf($actorId, $message->inboxId, [])->is(StartCause::First)
            && $this->runners->claimingRunnerOf($actorId)->isEmpty();
    }

    /**
     * Whether the agent's start in the inbox is still to come: it is recorded, and no worker began it.
     */
    public function isToCome(string $actorId, string $inboxId): bool
    {
        return AgentStart::query()->forActorId($actorId)->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->filter(static fn (AgentStart $start): bool => $start->stepsThatAre(StartStepStatus::Running) === [])
            ->isDefined();
    }

    /**
     * Whether the agent is there, at rest, and the inbox has no start that news would have to leave as it is.
     */
    private function takesNewStart(string $actorId, string $inboxId): bool
    {
        return $this->agents->agentOf($actorId)->isDefined()
            && ! $this->isBriefOnItsWay($actorId)
            && $this->isIdle($actorId, $inboxId)
            && ! $this->hasStartIn($actorId, $inboxId);
    }

    /**
     * Whether the agent awaits its brief, before which no news starts it.
     */
    private function isBriefOnItsWay(string $actorId): bool
    {
        return array_any(
            $this->frames->heldBy(HeldNoticesState::class, [$actorId]),
            static fn (HeldNoticesState $held): bool => $held->isBriefOnItsWay(),
        );
    }

    /**
     * Whether the agent runs no turn and no stop ended its work in the inbox.
     */
    private function isIdle(string $actorId, string $inboxId): bool
    {
        $filters = DriverRunFilters::byActors($actorId)->open()->inTurn();

        if ($this->lock->isTaken($actorId) || $this->runs->exists($filters)) {
            return false;
        }

        return $this->runs->findFirst(InboxSubject::runsOf($actorId, $inboxId))
            ->filter(static fn (DriverRunContract $run): bool => $run->waitsForMessage())
            ->isEmpty();
    }

    /**
     * Whether a start in the inbox runs or failed, which news leaves as it is.
     */
    private function hasStartIn(string $actorId, string $inboxId): bool
    {
        return AgentStart::query()->forActorId($actorId)->inInbox($inboxId)
            ->whereIn('status', [AgentStartStatus::Running, AgentStartStatus::Failed])
            ->exists();
    }
}
