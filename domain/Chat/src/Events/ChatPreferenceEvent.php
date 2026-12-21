<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A member changed how a chat appears in their tabs or list.
 */
interface ChatPreferenceEvent extends BusMessage
{
    public string $inboxId { get; }

    public string $actorId { get; }
}
