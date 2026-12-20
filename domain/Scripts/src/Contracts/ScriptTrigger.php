<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * Something a block of a script can wait for: an event that happened, or a hook called before something happens.
 */
interface ScriptTrigger
{
    /**
     * The values for this actor; none when the actor may not see it, and then nothing runs.
     *
     * @param  object  $occurrence
     * @param  Actor  $actor
     * @return Option<object>
     */
    public function valuesFor(object $occurrence, Actor $actor): Option;
}
