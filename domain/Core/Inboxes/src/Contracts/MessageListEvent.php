<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox has a message more or a message less, as opposed to one that was changed or read.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MessageListEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }

    public string $messageId { get; }

    /**
     * The actors in the inbox, the writer among them.
     *
     * @var list<string>
     */
    public array $memberActorIds { get; }
}
