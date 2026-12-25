<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A reaction to a message was given or taken back. Only what shows the reactions of messages listens to these, as nothing
 * else about the message or its chat changes.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MessageReactionEvent extends BusMessage
{
    public string $inboxId { get; }

    public string $messageId { get; }

    /**
     * The actor whose reaction it is.
     */
    public string $actorId { get; }

    public Reaction $reaction { get; }
}
