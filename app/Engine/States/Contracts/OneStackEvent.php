<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event about one actor that only the states of that actor act on. One that a state of the actor raises is walked in
 * the transaction of the walk that raised it.
 */
interface OneStackEvent extends BusMessage
{
    /**
     * The actor whose stack the event is for.
     */
    public string $actorId { get; }

    /**
     * Whether the states of the actor had the event already, so it goes only to listeners outside the states.
     */
    public bool $isWalked { get; }

    /**
     * The same event as one the states of the actor had.
     */
    public function walked(): static;
}
