<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something happened in a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }

    /**
     * The id of the mark the event is about.
     */
    public string $markId { get; }
}
