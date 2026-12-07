<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Records\AssignmentDestination;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Records\Contracts\DestinationProvider;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\Attributes\Lock;

/**
 * An inbox's destination is the inbox itself, as holder and as address.
 */
final readonly class InboxDestinationProvider implements DestinationProvider
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

    ) {}

    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        $inbox = $this->inbox->namedForAssignee($requested)->locked()->one()->resolve();

        return AssignmentDestination::resolved($inbox, $inbox);
    }
}
