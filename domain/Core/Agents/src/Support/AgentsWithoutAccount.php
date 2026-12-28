<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Ids;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use Domain\Core\Agents\Models\Agent;

/**
 * Finds the agents whose account is gone.
 */
final readonly class AgentsWithoutAccount
{
    public function __construct(private AccountsApi $accounts) {}

    /**
     * The agents that work on none of the accounts there are.
     *
     * @return ModelQuery<Agent>
     */
    public function query(): ModelQuery
    {
        $usedIds = Agent::query()->distinct()->textsOf('account_id');
        $presentIds = $this->accounts->findMany(AccountFilters::all()->only($usedIds), new Ids());

        return Agent::query()->onAccounts(array_values(array_diff($usedIds, $presentIds)));
    }
}
