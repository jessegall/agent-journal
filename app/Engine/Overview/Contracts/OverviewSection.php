<?php

declare(strict_types=1);

namespace App\Engine\Overview\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * What a domain gives an agent back when its session starts or its context was compacted, such as its memories.
 */
interface OverviewSection
{
    /**
     * The heading of the section.
     */
    public function heading(): string;

    /**
     * The lines of the section for the actor; none for an actor with nothing to know here.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function linesFor(Actor $actor): array;
}
