<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\AgentMenuHeadingData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What another domain says of the agent of a chat at the top of its menu, such as what it works by.
 */
interface AgentMenuHeading
{
    /**
     * The line of the agent.
     */
    public function headingOf(AgentContract $agent): AgentMenuHeadingData;
}
