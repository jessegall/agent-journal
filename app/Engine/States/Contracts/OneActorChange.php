<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event that changes what holds for the actor it names alone, so the prepared answers of the others stay.
 */
interface OneActorChange extends BusMessage
{
    public string $actorId { get; }
}
