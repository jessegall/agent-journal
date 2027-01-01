<?php

declare(strict_types=1);

namespace App\Engine\Overview\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Dto\OverviewText;

/**
 * A section whose heading says something about its lines, such as how many there are, so both are read at once.
 */
interface CountedOverviewSection extends OverviewSection
{
    /**
     * What the section says to the actor, under the heading that goes with it.
     */
    public function textFor(Actor $actor): OverviewText;
}
