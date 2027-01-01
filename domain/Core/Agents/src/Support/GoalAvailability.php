<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\AllowedSenderFilter;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Machine\MachineShares;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalCandidate;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Says whether an agent may be given a new goal.
 */
final readonly class GoalAvailability
{
    /**
     * The most agents counted as at work.
     */
    private const int AGENTS_LIMIT = 100;

    public function __construct(
        private Journal $journal,
        private Settings $settings,
        private FreeAgentActorIds $free,
        private PresenceReader $presence,
        private DriverRunStore $runs,
        private AllowedSenderFilter $senders,
        private RequiredGoals $required,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Whether the agent has nothing to do or to answer, takes new work and another agent may be woken.
     */
    public function isFreeWithPlace(string $actorId): bool
    {
        $filters = self::takingWork($actorId);

        return $this->required->of($actorId) === []
            && $this->free->read($filters, Agent::query(), static fn (Agent $agent): Agent => $agent) !== []
            && $this->hasPlace();
    }

    /**
     * Whether an eligible agent can take work within its turn or while idle and has no active goal.
     */
    public function mayTake(GoalCandidate $candidate, bool $isWithinTurn): bool
    {
        $actorId = $candidate->actorId;

        $isOpen = match ($isWithinTurn) {
            true => $this->isTakingWorkInTurn($actorId),
            false => $this->isFree($candidate) && $this->hasPlace(),
        };

        return $isOpen && ! $this->isAtWork($actorId);
    }

    /**
     * Whether an eligible agent is idle and owes no work.
     */
    private function isFree(GoalCandidate $candidate): bool
    {
        return $this->required->of($candidate->actorId) === [] && $this->free->among(collect([$candidate])) !== [];
    }

    /**
     * Whether the agent takes new work and is in a turn, none of which a user stopped. Only an answer or a report it owes
     * for a message that came during a turn or waited holds that back: the message a turn began with does not.
     */
    private function isTakingWorkInTurn(string $actorId): bool
    {
        $owesInBetween = array_any(
            $this->required->of($actorId),
            static fn (RequiredGoalItem $item): bool => $item->isCounted,
        );

        if ($owesInBetween) {
            return false;
        }

        $turns = $this->runs->findMany(DriverRunFilters::byActors($actorId)->inTurn()->open());

        return $turns->isNotEmpty()
            && $turns->doesntContain(static fn (DriverRunContract $run): bool => $run->isStopRequested);
    }

    /**
     * Whether the offer is assigned or its giver may send work and the agent has someone to reach.
     */
    public function mayBeGiven(GoalOffer $offer, GoalCandidate $candidate): bool
    {
        if ($offer->isAssigned) {
            return true;
        }

        if ($this->senders->allowedOf([$offer->giverActorId], $offer->actorId) === []) {
            return false;
        }

        $filters = InboxFilters::forAnyOf([$offer->actorId])->withUsers();

        return $candidate->parentId->isDefined() || $this->inboxes->exists($filters);
    }

    /**
     * Whether the agent works on a goal of any kind now.
     */
    private function isAtWork(string $actorId): bool
    {
        return $this->activeAmong([$actorId]) !== [];
    }

    /**
     * Whether another agent may be woken: those in a turn, and those at work on a goal, take a place.
     */
    private function hasPlace(): bool
    {
        $most = $this->settings->numberOf(MachineShares::AGENTS_AT_ONCE);

        if ($most === MachineShares::NO_LIMIT) {
            return true;
        }

        $filters = AgentFilters::forActors($this->presence->onlineActorIds())->listed()->undismissed();
        $listedIds = $filters->limit(self::AGENTS_LIMIT)->recordsOf(Agent::query())->pluck('actor_id')->values()->all();

        if ($listedIds === []) {
            return true;
        }

        $inTurn = $this->runs->findMany(DriverRunFilters::byActors($listedIds)->inTurn())->pluck('actorId')->all();

        return count(array_unique([...$inTurn, ...$this->activeAmong($listedIds)])) < $most;
    }

    /**
     * Those of the actors that work on a goal of any kind.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function activeAmong(array $actorIds): array
    {
        $active = [];

        foreach ($this->journal->extensions()->implementing(GoalSource::class)->make() as $source) {
            $found = GoalSourceCall::answerOr($source->activeAmong($actorIds, ...), []);

            array_push($active, ...array_intersect($actorIds, $found));
        }

        return $active;
    }

    /**
     * The agent of the actor while it is listed and takes new work.
     */
    private static function takingWork(string $actorId): AgentFilters
    {
        return AgentFilters::forActors($actorId)->listed()->undismissed()->takingNewTasks();
    }
}
