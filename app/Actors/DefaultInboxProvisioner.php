<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\DefaultInboxProvisioner as DefaultInboxProvisionerContract;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\InboxAddresses;

/**
 * Gives every newly admitted actor an ordinary inbox of its own, which the actor names as its default, in the caller's
 * transaction, so a failure undoes the actor's admission with it.
 */
final readonly class DefaultInboxProvisioner implements DefaultInboxProvisionerContract
{
    public function __construct(private InboxAddresses $addresses) {}

    public function provision(Actor&DefaultInboxHolder $actor, string $label): void
    {
        $actor->giveDefaultInbox(
            fn (): string => $this->addresses->open(new InboxMembers([ActorReference::of($actor)]), $label)->id,
        );
    }
}
