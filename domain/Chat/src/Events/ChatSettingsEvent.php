<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something about the settings of a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatSettingsEvent extends BusMessage
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }
}
