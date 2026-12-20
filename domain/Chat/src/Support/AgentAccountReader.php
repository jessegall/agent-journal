<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;

/**
 * Reads the accounts an agent of a chat can go on with.
 */
final readonly class AgentAccountReader
{
    /**
     * The accounts of the agent's own driver, the newest first; none for an agent whose model is not changed here.
     *
     * @param  AgentContract  $agent
     * @return Collection<int, Account>
     */
    public function accountsFor(AgentContract $agent): Collection
    {
        if (! $agent->hasChoosableSettings()) {
            return new Collection();
        }

        $provider = new ($agent->driver::provider())();

        return Account::query()->heldFor($provider)->newestFirst()->get();
    }
}
