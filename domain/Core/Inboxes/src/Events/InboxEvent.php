<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something happened to an inbox or its members.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(property: 'memberId', type: 'actor')]
#[PlacedIn(property: 'memberActorIds', type: 'actor')]
interface InboxEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }
}
