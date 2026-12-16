<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A state or behaviour that answers every event it has no method of its own for.
 */
interface AnyEventReceiver
{
    /**
     * Whether the receiver has anything to do for events of this class; called once per event, before any actor's
     * stack is read.
     *
     * @param  class-string<BusMessage>  $event
     * @return bool
     */
    public function receivesEvent(string $event): bool;

    /**
     * What the receiver yields for the event.
     *
     * @param  BusMessage  $event
     * @return iterable<mixed>
     */
    public function onEvent(BusMessage $event): iterable;
}
