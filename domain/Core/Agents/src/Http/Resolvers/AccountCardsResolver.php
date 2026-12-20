<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Override;

/**
 * The card of every account, the one added first on top.
 *
 * @implements PageResolver<list<AccountCardData>>
 */
final readonly class AccountCardsResolver implements PageResolver
{
    public function __construct(private DriverRunStore $runs, private DriverRegistry $drivers) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        $accounts = Account::query()->newestFirst()->get()->reverse();
        $agents = Agent::query()->newestNumberFirst()->get()->toBase()->groupBy('account_id');
        $workingIds = $this->runs->workingActorIds();

        return $accounts->map($this->cardOf(?, $agents, $workingIds))->values()->all();
    }

    /**
     * The card of the account with those of the agents that are on it.
     *
     * @param  Account  $account
     * @param  Collection<array-key, Collection<int, Agent>>  $agentsByAccount
     * @param  list<string>  $workingIds
     * @return AccountCardData
     */
    private function cardOf(Account $account, Collection $agentsByAccount, array $workingIds): AccountCardData
    {
        $mark = $this->drivers->markOf($account->provider->agentDriver());
        $agents = $agentsByAccount->get($account->id, new Collection());
        $workingAgents = $agents->whereIn('actor_id', $workingIds);

        return AccountCardData::ofAccount($account, $mark, $agents, $workingAgents);
    }
}
