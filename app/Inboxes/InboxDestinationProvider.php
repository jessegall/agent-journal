<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Models\Inbox;
use App\Records\Contracts\DestinationProvider;
use App\Records\Contracts\Destinations;
use App\Records\RecipientDestinations;
use App\Support\Assign\AssigneeIdentity;

/**
 * An inbox's destination is the inbox itself, as holder and as address.
 */
final readonly class InboxDestinationProvider implements DestinationProvider
{
    public function destinationsFor(AssigneeIdentity $requested): Destinations
    {
        $inbox = Inbox::query()->named()->whereKey($requested->id)->sharedLock()->firstOr(
            AssigneeUnavailable::throwing()->forActor($requested),
        );

        return RecipientDestinations::resolved($inbox, $inbox);
    }
}
