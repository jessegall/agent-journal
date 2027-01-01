<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Boxes were handed to an actor, whose root state then yields the messages.
 */
final readonly class BoxesHandedOver implements BoxEvent
{
    /**
     * @param  string  $receiverId
     * @param  list<BusMessage>  $yields
     */
    public function __construct(public string $receiverId, public array $yields) {}
}
