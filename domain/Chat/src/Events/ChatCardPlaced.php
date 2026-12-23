<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Enums\CardPlace;

/**
 * A user moved a floating card of the chat to another place.
 */
final readonly class ChatCardPlaced implements BusMessage
{
    public function __construct(public string $actorId, public string $cardKey, public CardPlace $place) {}
}
