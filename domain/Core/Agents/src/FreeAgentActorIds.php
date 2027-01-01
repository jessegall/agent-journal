<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Closure;
use Domain\Core\Agents\Dto\GoalCandidate;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentHoldupReader;
use Domain\Core\Agents\Support\BusyAgentReader;
use Domain\Core\Agents\Support\RestartingAgentReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the actors of the agents that can take work now, the one with nothing to do the longest first: online, in no
 * turn, waiting for nothing, not stopped by a user, with a last turn that did not fail and with usage left. A native
 * agent is never one, nor one the journal starts again after it dropped out.
 *
 * @implements ResultFormat<list<string>>
 */
#[ReadsWholeTable(
    'leaving out the started agents may walk every assignment in order, as when there are few',
    ['agent_assignments'],
)]
final readonly class FreeAgentActorIds implements ResultFormat
{
    public function __construct(
        private PresenceReader $presence,
        private DriverRunStore $runs,
        private BusyAgentReader $busy,
        private AgentHoldupReader $holdups,
        private RestartingAgentReader $restarting,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        /**
         * @var Collection<string, Agent> $agents
         */
        $agents = $filters->recordsOf($query);

        $candidates = $agents->map(static fn (Agent $agent): GoalCandidate => $agent->goalCandidate());

        return $this->among($candidates);
    }

    /**
     * The actors among the selected agents that are free to take work, oldest idle first.
     *
     * @param  Collection<covariant array-key, GoalCandidate>  $candidates
     * @return list<string>
     */
    public function among(Collection $candidates): array
    {
        $candidates = $candidates->reject(static fn (GoalCandidate $candidate): bool => $candidate->isNative);
        $online = $this->presence->onlineAmong($candidates->pluck('actorId')->values()->all());

        if ($online === []) {
            return [];
        }

        $agents = $candidates->whereIn('actorId', $online)->keyBy('actorId');
        $newestRuns = $this->runs->findMany(DriverRunFilters::newestOfActors($online));
        $idleSince = $this->restingSince($online, $newestRuns);
        $ids = array_values(array_diff(array_keys($idleSince), $this->holdups->waitingAmong(array_keys($idleSince))));
        $ids = array_values(array_diff($ids, $this->usedUpAmong($agents, $ids)));
        $ids = array_values(array_diff($ids, $this->restarting->among($ids, $newestRuns)));

        usort($ids, static fn (string $one, string $other): int => $idleSince[$one] <=> $idleSince[$other]);

        $parentIds = $this->busy->parentsAmong($agents->only($ids)->pluck('id')->values()->all());

        return array_values(array_filter($ids, static fn (string $id): bool => ! in_array($agents[$id]->id, $parentIds, true)));
    }

    /**
     * Since when each of the agents has been in no turn, by its actor; one in a turn or stopped by a user is not among
     * them, and one that never ran has rested the longest.
     *
     * @param  list<string>  $actorIds
     * @param  Collection<array-key, covariant DriverRunContract>  $newestRuns
     * @return array<string, int>
     */
    private function restingSince(array $actorIds, Collection $newestRuns): array
    {
        $since = array_fill_keys($actorIds, 0);

        foreach ($newestRuns as $run) {
            if (self::isUnavailable($run)) {
                unset($since[$run->actorId]);

                continue;
            }

            $since[$run->actorId] = $run->updatedAt->getTimestamp();
        }

        return $since;
    }

    /**
     * Whether the agent's newest run has it in a turn or failed, or a user stopped it.
     */
    private static function isUnavailable(DriverRunContract $run): bool
    {
        return $run->isStopRequested || $run->hasFailed || ($run->isInTurn && ! $run->isEnded);
    }

    /**
     * Those of the actors whose account has no usage left.
     *
     * @param  Collection<string, GoalCandidate>  $agents  by their actors
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function usedUpAmong(Collection $agents, array $actorIds): array
    {
        $accountIds = $agents->only($actorIds)->pluck('accountId')->filter()->unique()->values()->all();
        $usedUp = $this->holdups->usedUpAccountsAmong($accountIds);

        return $agents->only($actorIds)
            ->filter(static fn (GoalCandidate $agent): bool => in_array($agent->accountId, $usedUp, true))
            ->keys()
            ->values()
            ->all();
    }
}
