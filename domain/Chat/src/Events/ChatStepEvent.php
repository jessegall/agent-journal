<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\HeardInPlace;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An agent took a step in a chat, such as a command it ran. The conversation takes its line from the broadcast of the step
 * itself, so only a panel that lists the steps is read again.
 */
#[HeardInPlace]
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatStepEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }
}
