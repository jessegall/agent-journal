<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Contracts\KnownFrameReader;
use Closure;
use Domain\Core\Agents\Contracts\WorkWaitSource;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\BusyAgentReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the actors of the agents that can take work now, the one with nothing to do the longest first: online, in no
 * turn, waiting for nothing, not stopped by a user, with a last turn that did not fail and with usage left. A native
 * agent is never one.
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
        private KnownFrameReader $frames,
        private BusyAgentReader $busy,
        private AccountsApi $accounts,
        private Journal $journal,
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

        $agents = $agents->toBase()->reject(static fn (Agent $agent): bool => $agent->isNative());
        $online = $this->presence->onlineAmong($agents->pluck('actor_id')->values()->all());

        if ($online === []) {
            return [];
        }

        $agents = $agents->whereIn('actor_id', $online)->keyBy('actor_id');
        $idleSince = $this->restingSince($online);
        $ids = array_values(array_diff(array_keys($idleSince), $this->waitingAmong(array_keys($idleSince))));
        $ids = array_values(array_diff($ids, $this->usedUpAmong($agents, $ids)));

        usort($ids, static fn (string $one, string $other): int => $idleSince[$one] <=> $idleSince[$other]);

        $parentIds = $this->busy->parentsAmong($agents->only($ids)->pluck('id')->values()->all());

        return array_values(array_filter($ids, fn (string $id): bool => ! in_array($agents[$id]->id, $parentIds, true)
            || $this->busy->atWorkFor($agents[$id]->id)->isEmpty()));
    }

    /**
     * Since when each of the agents has been in no turn, by its actor; one in a turn or stopped by a user is not among
     * them, and one that never ran has rested the longest.
     *
     * @param  list<string>  $actorIds
     * @return array<string, int>
     */
    private function restingSince(array $actorIds): array
    {
        $since = array_fill_keys($actorIds, 0);

        foreach ($this->runs->findMany(DriverRunFilters::newestOfActors($actorIds)) as $run) {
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
     * Those of the actors that wait for a process or an answer.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function waitingAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $waiting = $this->frames->holdersOf(WaitingState::class, $actorIds);

        foreach ($this->journal->extensions()->implementing(WorkWaitSource::class)->make() as $source) {
            array_push($waiting, ...$source->waitingActorIds($actorIds));
        }

        return $waiting;
    }

    /**
     * Those of the actors whose account has no usage left.
     *
     * @param  Collection<string, Agent>  $agents  by their actors
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function usedUpAmong(Collection $agents, array $actorIds): array
    {
        $accountIds = $agents->only($actorIds)->pluck('account_id')->filter()->unique()->values()->all();

        if ($accountIds === []) {
            return [];
        }

        $usedUp = $this->accounts->findMany(AccountFilters::all()->only($accountIds))
            ->filter(self::hasNoUsage(...))
            ->keys()
            ->all();

        return $agents->only($actorIds)
            ->filter(static fn (Agent $agent): bool => in_array($agent->account_id, $usedUp, true))
            ->keys()
            ->values()
            ->all();
    }

    /**
     * Whether a limit of the account is used up and has not started again.
     */
    private static function hasNoUsage(AccountContract $account): bool
    {
        return array_any(
            $account->usageLimits,
            static fn (UsageLimitData $limit): bool => $limit->isUsedUp() && ! $limit->isOver(),
        );
    }
}
