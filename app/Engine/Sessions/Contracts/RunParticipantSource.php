<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunParticipant;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Says who a subagent is that a driver started itself, so its calls count as its own work. The domain that keeps the
 * agents registers one among its extensions.
 */
interface RunParticipantSource
{
    /**
     * Who the subagent is whose call came in, made known as one of the run's agent when nobody saw it start; none for
     * one that has no agent.
     *
     * @param  DriverRun  $giver  the run of the agent that started it, as far as its driver says
     * @param  NativeSubagentData  $seen
     * @return Option<RunParticipant>
     */
    public function participantOf(DriverRun $giver, NativeSubagentData $seen): Option;
}
