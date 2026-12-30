<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An actor came into an inbox or left one, for a page that follows the actor or who is in the inbox.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(property: 'memberId', type: 'actor')]
interface InboxMembershipEvent extends BusMessage
{
    /**
     * The inbox the actor came into or left.
     */
    public string $inboxId { get; }

    /**
     * The actor that came or left.
     */
    public string $memberId { get; }
}
