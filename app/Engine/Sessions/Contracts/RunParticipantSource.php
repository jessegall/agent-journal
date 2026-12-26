<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunParticipant;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Says who a native agent is, so its calls count as its own work. The domain that keeps the agents registers one
 * among its extensions.
 */
interface RunParticipantSource
{
    /**
     * Who the native agent is whose call came in, made known as one of the run's agent when nobody saw it start; none
     * for one the journal does not know.
     *
     * @param  DriverRun  $giver  the run of the agent that started it, as far as its driver says
     * @param  NativeSubagentData  $seen
     * @return Option<RunParticipant>
     */
    public function participantOf(DriverRun $giver, NativeSubagentData $seen): Option;
}
