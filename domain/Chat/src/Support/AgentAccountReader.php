<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Database\Eloquent\Builder;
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

        return Account::query()->heldFor($provider)
            ->where(static fn (Builder $offered) => $offered
                ->where('id', $agent->accountId)
                ->orWhere(static fn (Builder $usable) => $usable->allowedFor($viewerId)))
            ->newestFirst()
            ->get();
    }
}
