<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Inboxes\Concerns\ResolvesNamedInboxes;
use App\Inboxes\Models\Inbox;
use App\Records\AssignmentDestination;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Records\Contracts\DestinationProvider;
use App\Support\Assign\AssigneeIdentity;

/**
 * An inbox's destination is the inbox itself, as holder and as address.
 *
 * @deprecated
 */
final readonly class InboxDestinationProvider implements DestinationProvider
{
    use ResolvesNamedInboxes;

    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        $inbox = self::lockedNamedInboxOf($requested);

        return AssignmentDestination::resolved($inbox, $inbox);
    }
}
