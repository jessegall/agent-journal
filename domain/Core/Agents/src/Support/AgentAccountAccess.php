<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Models\User;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which accounts agents run on: a user starts them on the accounts they may use, and an agent on its own account or one
 * that every user in its chat may use.
 */
final readonly class AgentAccountAccess
{
    public function __construct(
        private InboxesApi $inboxes,
        private UserChatReader $userChats,
        private CurrentActor $current,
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
        $accounts = Account::query()->heldFor($provider)->newestFirst();

        foreach (Agent::query()->forActorId($actorId)->option() as $agent) {
            $userIds = $this->userIdsOf($agent);

            return $accounts->where(static fn (Builder $usable) => $usable
                ->where('id', $agent->account_id)
                ->orWhere(static fn (Builder $shared) => $shared->allowedFor(...$userIds)))->get();
        }

        return $accounts->allowedFor($actorId)->get();
    }

    /**
     * Refuses to start an agent on an account the acting actor may not use; the journal itself may use every account.
     */
    public function assertMayStart(Account $account): void
    {
        foreach ($this->current->acting() as $actor) {
            $isAllowed = $account->isAllowedFor($actor->actorId())
                || $this->accountsFor($actor->actorId(), $account->provider)->contains($account)
                || $this->isLoginBeside($account, $actor->actorId());

            if (! $isAllowed) {
                throw AccountRefused::notAllowed($account->label);
            }
        }
    }

    /**
     * Whether the account is the login, on their own computer, of a user the actor works for as an agent on that computer.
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
     * The users the agent works for: those in its chat, or for a subagent those of the agent that started it; none when no
     * user takes part.
     *
     * @param  Agent  $agent
     * @return list<string>
     */
    public function userIdsOf(Agent $agent): array
    {
        foreach ($this->userChats->chatOf($agent->actor_id) as $inboxId) {
            $memberIds = $this->inboxes->memberActorIds($inboxId);

            return array_values(User::query()->whereKey($memberIds)->pluck('id')->all());
        }

        foreach ($agent->parent_id as $parentId) {
            return $this->userIdsOf(Agent::query()->findOrFail($parentId));
        }

        return [];
    }
}
