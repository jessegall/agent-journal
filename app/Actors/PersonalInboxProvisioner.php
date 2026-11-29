<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\PersonalInboxProvisioner as PersonalInboxProvisionerContract;
use App\Inboxes\InboxAddresses;
use App\Inboxes\Values\InboxMembers;
use App\Models\Inboxes\Inbox;
use App\Support\ActorReference;

/**
 * Gives every newly admitted actor an ordinary inbox of its own, bound to it by its personal name, in the caller's
 * transaction, so a failure undoes the actor's admission with it.
 */
final readonly class PersonalInboxProvisioner implements PersonalInboxProvisionerContract
{
    public function __construct(private InboxAddresses $addresses) {}

    public function provision(ActorReference $actor, string $label): void
    {
        $inbox = $this->addresses->open(new InboxMembers([$actor]), $label);

        $inbox->bindName(Inbox::resolvePersonalName($actor));
    }
}
