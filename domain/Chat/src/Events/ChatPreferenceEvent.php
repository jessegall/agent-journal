<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A member changed how a chat appears in their tabs or list.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatPreferenceEvent extends BusMessage
{
    public string $inboxId { get; }

    public string $actorId { get; }
}
