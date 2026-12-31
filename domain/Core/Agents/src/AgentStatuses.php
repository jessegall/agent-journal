<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Closure;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\AgentStartsReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives how each of the agents stands in one inbox while it runs no turn, by its id.
 */
final readonly class AgentStatuses implements Contracts\AgentStatuses
{
    /**
     * @param  KnownFrameReader  $frames
     * @param  AgentRunnerResolver  $runners
     * @param  PresenceReader  $presence
     * @param  AgentStartsReader  $starts
     * @param  Option<string>  $inboxId  the inbox they stand in; none until it is chosen, and then nothing can be read
     */
    public function __construct(
        private KnownFrameReader $frames,
        private AgentRunnerResolver $runners,
        private PresenceReader $presence,
        private AgentStartsReader $starts,
        private Option $inboxId = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inInbox(string $inboxId): self
    {
        return clone ($this, ['inboxId' => new Some($inboxId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Agent> $agents
         */
        $agents = $filters->recordsOf($query);

        $actorIds = $agents->map(static fn (Agent $agent): string => $agent->actorId())->values()->all();
        $claimedIds = $this->runners->claimedAmong($actorIds);
        $startingIds = $this->runners->aboutToStartAmong($claimedIds);

        return $agents->map($this->statusOf(?, $claimedIds, $startingIds));
    }

    /**
     * The status of the agent in the inbox.
     *
     * @param  Agent  $agent
     * @param  list<string>  $claimedIds  the agents of the list that run in a place of their own
     * @param  list<string>  $startingIds  the agents of the list that are about to be started
     * @return AgentStatus
     */
    private function statusOf(Agent $agent, array $claimedIds, array $startingIds): AgentStatus
    {
        $actorId = $agent->actorId();
        $inboxId = $this->inboxId->get();
        $isOnline = $this->presence->isOnline($actorId);
        $isAboutToStart = ! $isOnline && in_array($actorId, $startingIds, true);
        $isAway = ! $isOnline && ! $isAboutToStart && in_array($actorId, $claimedIds, true);
        $states = $this->frames->statesLike($agent, WaitingState::class, ReplyOwingState::class);
        $wait = array_find($states, static fn (ActorState $state): bool => $state instanceof WaitingState);

        $owesReply = array_any(
            $states,
            static fn (ActorState $state): bool => $state instanceof ReplyOwingState && $state->awaitsTurnIn($inboxId),
        );

        $start = $this->starts->runningStartOf($actorId, $inboxId);
        $awaited = Option::fromValue($wait)->map(static fn (WaitingState $state): string => $state->title);

        return new AgentStatus(
            $actorId,
            $owesReply,
            $isOnline,
            $isAway,
            $awaited,
            $isAboutToStart || $start->isDefined(),
            $start->flatMap(AgentStartsReader::lineOf(...)),
            $this->starts->hasFailed($actorId, $inboxId),
            $start->flatMap(static fn (AgentStartResource $running): Option => StartProgressData::waitAmong($running->steps)),
        );
    }
}
