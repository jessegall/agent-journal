<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which accounts agents run on: a user starts them on the accounts they may use, and an agent on its own account or one
 * that its owner may use.
 */
final readonly class AgentAccountAccess
{
    public function __construct(
        private CurrentActor $current,
        private UserReader $users,
    ) {}

    /**
     * The accounts of the provider the actor may start an agent on, the newest first.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return Collection<int, Account>
     */
    public function accountsFor(string $actorId, AccountProvider $provider): Collection
    {
        return $this->usableAccounts($actorId, $provider)->get();
    }

    /**
     * The newest account the actor may use with the provider. None when no account is available.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function newestUsableAccountId(string $actorId, AccountProvider $provider): Option
    {
        $account = $this->usableAccounts($actorId, $provider)->first(['id']);

        return Option::fromValue($account?->id);
    }

    /**
     * Accounts the actor may use with the provider, newest first.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return ModelQuery<Account>
     */
    private function usableAccounts(string $actorId, AccountProvider $provider): ModelQuery
    {
        $accounts = Account::query()->heldFor($provider)->newestFirst();

        foreach (Agent::query()->forActorId($actorId)->option() as $agent) {
            $userIds = $this->userIdsOf($agent);

            return $accounts->where(static fn (Builder $usable) => $usable
                ->where('id', $agent->account_id)
                ->orWhere(static fn (Builder $shared) => $shared->allowedFor(...$userIds)));
        }

        return $accounts->allowedFor($actorId);
    }

    /**
     * Refuses to start an agent on an account the acting actor may not use; the journal itself may use every account.
     */
    public function assertMayStart(Account $account): void
    {
        foreach ($this->current->acting() as $actor) {
            if (! $this->isStartAllowedOn($account, $actor->actorId())) {
                throw AccountRefused::notAllowed($account->label);
            }
        }
    }

    /**
     * Whether the actor may start an agent on the account: it is allowed for them, one they may use, or a login beside
     * them.
     */
    private function isStartAllowedOn(Account $account, string $actorId): bool
    {
        return $account->isAllowedFor($actorId)
            || $this->accountsFor($actorId, $account->provider)->contains($account)
            || $this->isLoginBeside($account, $actorId);
    }

    /**
     * Whether the account is the login, on their own machine, of a user the actor works for as an agent on that
     * machine.
     */
    private function isLoginBeside(Account $account, string $actorId): bool
    {
        foreach ($account->actor_id as $userId) {
            return Agent::query()->forActorId($actorId)->option()
                ->filter(static fn (Agent $agent): bool => $agent->isLocal())
                ->map(fn (Agent $agent): bool => in_array($userId, $this->userIdsOf($agent), true))
                ->getOrElse(false);
        }

        return false;
    }

    /**
     * Refuses a turn of an agent on an account that nobody in its chat may use any more.
     */
    public function assertMayGoOn(Agent $agent): void
    {
        $account = $agent->account;

        if ($account->is_for_everyone) {
            return;
        }

        $userIds = $this->userIdsOf($agent);

        if ($userIds !== [] && ! array_any($userIds, $account->isAllowedFor(...))) {
            throw AccountRefused::notAllowed($account->label);
        }
    }

    /**
     * The users the agent works for: its owner, or for a subagent the owner of the agent that started it; none when it
     * belongs to no user.
     *
     * @param  Agent  $agent
     * @return list<string>
     */
    public function userIdsOf(Agent $agent): array
    {
        foreach (Option::fromValue($agent->owner_actor_id) as $ownerId) {
            return array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among([$ownerId]));
        }

        foreach ($agent->parent_id as $parentId) {
            return $this->userIdsOf(Agent::query()->findOrFail($parentId));
        }

        return [];
    }
}
