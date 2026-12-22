<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;

/**
 * Gives the driver some actors run their driver on, such as an agent's.
 */
interface ActorDriverSource
{
    /**
     * The driver the actor runs on; none for an actor this source does not know.
     *
     * @param  Actor  $actor
     * @return Option<class-string<Driver>>
     */
    public function driverOf(Actor $actor): Option;

    /**
     * Whether the actor works in its container; false for an actor this source does not know.
     */
    public function worksInAgentContainer(Actor $actor): bool;
}
