<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccounts;

/**
 * A connection gives its data to the actor it is for, and is changed by its owner alone.
 */
final class IntegrationAccountPolicy
{
    public function __construct(private ChatOwnerAccounts $accounts, private JournalOwners $owners) {}

    /**
     * Whether the actor may read what the service gives with the account.
     */
    public function view(Actor $actor, IntegrationAccount $account): bool
    {
        return $account->actor_id === $actor->actorId()
            || $account->isOwnedBy($actor)
            || $this->owners->includes($actor);
    }

    /**
     * Whether the actor may call the account's service: its own account, or the account of the person who owns a chat
     * the actor is in and the account is used in, so an agent works with what its user connected.
     */
    public function use(Actor $actor, IntegrationAccount $account): bool
    {
        return $this->view($actor, $account) || $this->accounts->includes($actor, $account);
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
