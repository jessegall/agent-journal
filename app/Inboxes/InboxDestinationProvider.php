<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Records\AssignmentDestination;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Records\Contracts\DestinationProvider;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\Attributes\Resolver;

/**
 * An inbox's destination is the inbox itself, as holder and as address.
 */
final readonly class InboxDestinationProvider implements DestinationProvider
{
    public function __construct(#[Resolver(lock: true)]
        private InboxResolver $inboxResolver) {}

    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        $inbox = $this->inboxResolver->namedForAssignee($requested)->one()->resolve();

        return AssignmentDestination::resolved($inbox, $inbox);
    }
}
