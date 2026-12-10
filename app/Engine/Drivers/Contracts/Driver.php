<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DriverStart;

/**
 * One way a provider's program runs, such as Claude's stream-json mode: it starts the program and hands back the run.
 */
interface Driver
{
    public function start(DriverStart $start, DriverEvents $events): RunningDriver;
}
