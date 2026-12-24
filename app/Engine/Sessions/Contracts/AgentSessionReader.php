<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads when an agent worked with which driver, from the sessions it has on each.
 */
#[Bind(Sessions\AgentSessionReader::class)]
interface AgentSessionReader
{
    /**
     * Whether the agent worked with another driver in its last turn.
     *
     * @param  Actor  $agent
     * @param  class-string<Driver>  $driver
     * @return bool
     */
    public function isBackFromAnother(Actor $agent, string $driver): bool;

    /**
     * When the agent last ran a turn on the driver; none while it never did.
     *
     * @param  Actor  $agent
     * @param  class-string<Driver>  $driver
     * @return Option<CarbonInterface>
     */
    public function lastTurnOn(Actor $agent, string $driver): Option;

    /**
     * How many sessions of the actors run on an image of their own choice of drivers, which each keeps.
     *
     * @param  list<string>  $actorIds
     * @return int
     */
    public function countOnImages(array $actorIds): int;
}
