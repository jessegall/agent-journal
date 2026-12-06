<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\DefaultInboxProvisioner as DefaultInboxProvisionerContract;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\InboxMembershipService;

/**
 * Gives every newly admitted actor an ordinary inbox of its own, which the actor names as its default, in the caller's
 * transaction, so a failure undoes the actor's admission with it.
 */
final readonly class DefaultInboxProvisioner implements DefaultInboxProvisionerContract
{
    public function __construct(private InboxMembershipService $addresses) {}

    public function provision(Actor&DefaultInboxHolder $actor, string $label): void
    {
        $reference = ActorReference::of($actor);
        $locked = $actor::findLockedHolder($reference->id);

        if (! $locked->hasDefaultInbox()) {
            $members = InboxMemberGroup::of([$reference]);
            $inbox = $this->addresses->open($members, $label);
            $locked->nameDefaultInbox($inbox->id);
        }

        $actor->rememberDefaultInbox($locked->defaultInboxId());
    }
}
