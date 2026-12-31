<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What an agent waits for before it goes on with the account chosen for it, as another domain sees it.
 */
interface AgentAccountWait
{
    /**
     * The words of what the agent waits for; none for one that waits for nothing.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    public function waitOf(AgentContract $agent): Option;
}
