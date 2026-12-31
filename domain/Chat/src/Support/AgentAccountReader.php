<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\PageMemory;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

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
     * The accounts the agent can go on with in the place it works; none for one whose model is not changed here.
     *
     * @param  AgentContract  $agent
     * @return Collection<string, covariant AccountContract>
     */
    public function accountsFor(AgentContract $agent): Collection
    {
        return $this->listedFor($agent)->filter(self::canUse($agent, ?));
    }

    /**
     * The accounts the menu of the agent lists, those of its own provider first: the one it runs on, those the viewer may
     * use, and on a machine the sign-in of that machine.
     *
     * @param  AgentContract  $agent
     * @return Collection<string, covariant AccountContract>
     */
    public function listedFor(AgentContract $agent): Collection
    {
        if (! $agent->hasChoosableSettings()) {
            return new Collection();
        }

        $viewerId = $this->current->actor()->actorId();
        $provider = $agent->driver::provider();

        return $this->accounts->findMany(AccountFilters::allowedFor($viewerId))
            ->filter(self::isBeside($agent, ?))
            ->union(new Collection([...$this->accountOf($agent)])->keyBy('id'))
            ->sortBy(static fn (AccountContract $account): int => $account->provider instanceof $provider ? 0 : 1);
    }

    /**
     * Whether the agent can go on with the account in the place it works now; the one it runs on always.
     */
    public static function canUse(AgentContract $agent, AccountContract $account): bool
    {
        return $account->id === $agent->accountId || $agent->driver::driverOn($account)->isDefined();
    }

    /**
     * Whether the account is a login the journal holds, or the sign-in of the machine the agent works on.
     */
    private static function isBeside(AgentContract $agent, AccountContract $account): bool
    {
        if (! $account->isLocal) {
            return true;
        }

        return ! $agent->worksInAgentContainer && $agent->ownerActorId->select($account->ownerActorId)->isDefined();
    }
}
