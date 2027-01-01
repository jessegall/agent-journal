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
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Core\Agents\Models\Agent;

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
     * Whether the agent takes new work and is in a turn, none of which a user stopped. Only an answer or a report it owes
     * for a message that came during a turn or waited holds that back: the message a turn began with does not.
     */
    public function isTakingWorkInTurn(string $actorId): bool
    {
        $owesInBetween = array_any(
            $this->required->of($actorId),
            static fn (RequiredGoalItem $item): bool => $item->isCounted,
        );

        if ($owesInBetween || self::takingWork($actorId)->recordsOf(Agent::query())->isEmpty()) {
            return false;
        }

        $turns = $this->runs->findMany(DriverRunFilters::byActors($actorId)->inTurn()->open());

        return $turns->isNotEmpty()
            && $turns->doesntContain(static fn (DriverRunContract $run): bool => $run->isStopRequested);
    }

    /**
     * Whether the work is assigned already, or else nobody gave the agent work and its giver may put it to work.
     */
    public function mayBeGiven(GoalOffer $offer): bool
    {
        if ($offer->isAssigned) {
            return true;
        }

        if ($this->senders->allowedOf([$offer->giverActorId], $offer->actorId) === []) {
            return false;
        }

        return self::takingWork($offer->actorId)->withoutHandedWork()->recordsOf(Agent::query())->isNotEmpty();
    }

    /**
     * Whether the agent works on a goal of any kind now.
     */
    public function isAtWork(string $actorId): bool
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
