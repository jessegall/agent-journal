<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something happened to what is pinned at the top of a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatPinEvent extends BusMessage
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }

    /**
     * The id of the pin the event is about.
     */
    public string $pinId { get; }
}
