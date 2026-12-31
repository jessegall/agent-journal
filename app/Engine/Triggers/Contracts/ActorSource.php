<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Dto\TriggerFacts;

/**
 * Says for whom an event happened, and what it says about each of them.
 */
interface ActorSource
{
    /**
     * The facts for each actor the event happened to; nothing for an event that names none.
     *
     * @param  BusMessage  $event
     * @return iterable<TriggerFacts>
     */
    public function factsFor(BusMessage $event): iterable;
}
