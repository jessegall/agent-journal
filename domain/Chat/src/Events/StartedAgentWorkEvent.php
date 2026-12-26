<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A child agent's work changed in the chat that started it or one of its parents.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface StartedAgentWorkEvent extends BusMessage
{
    public string $inboxId { get; }
}
