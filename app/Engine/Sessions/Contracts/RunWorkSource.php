<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Sessions\Models\DriverRun;

/**
 * Says whether something of a run is still to come once its driver's session ended, such as news for the agent, so the
 * run goes on with the next prompt.
 */
interface RunWorkSource
{
    /**
     * Whether the run still has something to wait for or to take.
     */
    public function hasWorkFor(DriverRun $run): bool;
}
