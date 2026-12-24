<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something changed in how a chat is shared with another journal, which the page of the chat shows.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface SharedChatEvent extends BusMessage
{
    /**
     * The inbox of the chat; none once it was deleted.
     *
     * @var Option<string>
     */
    public Option $inboxId { get; }
}
