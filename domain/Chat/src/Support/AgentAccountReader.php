<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the accounts an agent of a chat can go on with.
 */
#[Scoped]
final readonly class AgentAccountReader
{
    public function __construct(
        private CurrentActor $current,
        private AccountsApi $accounts,
        private PageMemory $page,
    ) {}

    /**
     * The account the agent runs on; none when it is gone.
     *
     * @param  AgentContract  $agent
     * @return Option<AccountContract>
     */
    public function accountOf(AgentContract $agent): Option
    {
        $id = $agent->accountId;

        return $this->page->remember(self::class.$id, fn (): Option => $this->accounts->findById($id));
    }

    /**
     * The account the agent runs on and those of its driver the viewer may use, the newest first; none for an agent whose model is not changed here.
     *
     * @param  AgentContract  $agent
     * @return Collection<string, covariant AccountContract>
     */
    public function accountsFor(AgentContract $agent): Collection
    {
        if (! $agent->hasChoosableSettings()) {
            return new Collection();
        }

        $provider = new ($agent->driver::provider())();

        $viewerId = $this->current->actor()->actorId();

        $filters = AccountFilters::offeredTo($provider, $viewerId, new Some($agent->accountId));
        $offered = $this->accounts->findMany($filters)->filter(self::canUse($agent, ?));

        if ($offered->has($agent->accountId)) {
            return $offered;
        }

        // The user's own account on their machine is offered to nobody, and the agent that runs on it keeps it.
        return $offered->union(new Collection([...$this->accountOf($agent)])->keyBy('id'));
    }

    /**
     * Whether the agent can go on with the account in the place it works now; the one it runs on always.
     */
    private static function canUse(AgentContract $agent, AccountContract $account): bool
    {
        return $account->id === $agent->accountId || $agent->driver::driverOn($account)->isDefined();
    }
}
