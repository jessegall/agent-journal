<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Dto\WorkingAgent;

/**
 * Agents that work in a project without a folder of the journal, such as those of a terminal on the user's own machine.
 */
interface ProjectAgentSource
{
    /**
     * The agents that work in the project now.
     *
     * @param  string  $projectId
     * @return list<WorkingAgent>
     */
    public function agentsIn(string $projectId): array;

    /**
     * The event groups that change which agents these are or what they do.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
