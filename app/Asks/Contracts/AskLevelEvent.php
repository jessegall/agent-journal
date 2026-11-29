<?php

declare(strict_types=1);

namespace App\Asks\Contracts;

use App\Contracts\Events\Event;

/**
 * A change of one step of an ask: assigned, answered, or what came of asking for a turn or telling its holder.
 */
interface AskLevelEvent extends Event
{
    public string $askId { get; }

    public string $levelId { get; }
}
