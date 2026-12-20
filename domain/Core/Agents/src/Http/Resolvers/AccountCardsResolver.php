<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountAgentsData;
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
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        $agentCounts = Agent::query()->countedByAccount()->pluck('agent_count', 'account_id');
        $working = Agent::query()->working()->get()->groupBy('account_id');
        $cards = [];

        foreach (Account::query()->newestFirst()->get()->reverse() as $account) {
            $agents = AccountAgentsData::ofAgents((int) $agentCounts->get($account->id, 0), $working->get($account->id, new Collection()));

            $cards[] = $this->cardOf($account, $agents);
        }

        return $cards;
    }

    /**
     * The card of the account with the agents on it, and the mark of its provider's driver.
     */
    private function cardOf(Account $account, AccountAgentsData $agents): AccountCardData
    {
        $mark = $this->drivers->markOf($account->provider->agentDriver());

        return AccountCardData::fromAccount($account, $mark, $agents);
    }
}
