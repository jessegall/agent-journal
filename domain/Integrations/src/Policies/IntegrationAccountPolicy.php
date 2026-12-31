<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccountReader;

/**
 * A connection gives its data to the actor it is for, and is changed by its owner alone.
 */
final class IntegrationAccountPolicy
{
    public function __construct(
        private ChatOwnerAccountReader $accounts,
        private JournalOwners $owners,
        private ActorUserReader $users,
    ) {}

    /**
     * Whether the actor may read what the service gives with the account: the one it is for, the user that one works for,
     * who connects it, and its owner.
     */
    public function view(Actor $actor, IntegrationAccount $account): bool
    {
        return in_array($account->actor_id, $this->users->idsUnder($actor->actorId()), true)
            || $account->isOwnedBy($actor)
            || $this->owners->includes($actor);
    }

    /**
     * Whether the actor may call the account's service: a user with an account they may read, and an agent with one that is
     * on in every chat its turn counts for, also when that agent asked for it.
     */
    public function use(Actor $actor, IntegrationAccount $account): bool
    {
        $isOfUser = new UserActorType()->includes($actor) && $this->view($actor, $account);

        return $isOfUser || $this->isOpenOwn($actor, $account) || $this->accounts->includes($actor, $account);
    }

    /**
     * Whether the account is the actor's own and its lists leave it that one.
     */
    private function isOpenOwn(Actor $actor, IntegrationAccount $account): bool
    {
        return $account->isOwnedBy($actor) && $this->accounts->isListedFor($actor, $account->id);
    }

    /**
     * Whether the actor may approve the reads of the account or renew its code.
     */
    public function update(Actor $actor, IntegrationAccount $account): bool
    {
        return $account->isOwnedBy($actor);
    }

    /**
     * Whether the actor may disconnect the account.
     */
    public function delete(Actor $actor, IntegrationAccount $account): bool
    {
        return $this->update($actor, $account);
    }
}
