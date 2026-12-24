<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The domain's values of an event for one actor.
 */
interface EventValues
{
    /**
     * The values the actor may read, if the record is available.
     *
     * @param  BusMessage  $occurrence
     * @param  Actor  $actor
     * @return Option<JournalDto>
     */
    public function valuesFor(BusMessage $occurrence, Actor $actor): Option;
}
