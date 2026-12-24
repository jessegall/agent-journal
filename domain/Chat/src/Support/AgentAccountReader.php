<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;

/**
 * Reads the accounts an agent of a chat can go on with.
 */
final readonly class AgentAccountReader
{
    public function __construct(private CurrentActor $current) {}

    /**
     * The account the agent runs on and those of its driver the viewer may use, the newest first; none for an agent whose model is not changed here.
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

        $viewerId = $this->current->actor()->actorId();

        return Account::query()->offeredTo($provider, [$viewerId], new Some($agent->accountId))->get();
    }
}
