<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DriverStartOptions;

/**
 * A driver the journal starts itself, such as Claude in its agent's container.
 */
interface LaunchableDriver extends Driver
{
    /**
     * Starts the driver and reports its output, hook calls and end to the events.
     */
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver;
}
