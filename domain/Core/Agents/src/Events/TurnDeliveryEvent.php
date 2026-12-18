<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of the messages handed to an agent's turn.
 */
interface TurnDeliveryEvent extends BusMessage
{
    /**
     * The delivery the event is about.
     */
    public string $deliveryId {
        get;
    }

    /**
     * The actor whose agent gets the messages.
     */
    public string $actorId {
        get;
    }

    /**
     * The inbox the messages are in.
     */
    public string $inboxId {
        get;
    }
}
