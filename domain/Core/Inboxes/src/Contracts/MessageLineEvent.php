<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A message of an inbox came, changed or went, or a file of one did; not that somebody read it.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MessageLineEvent extends BusMessage
{
    /**
     * The inbox of the message.
     */
    public string $inboxId { get; }
}
