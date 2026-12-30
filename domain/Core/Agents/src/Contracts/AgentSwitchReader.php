<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Data\AgentSwitchesData;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the switches a user has for what an agent may do.
 */
#[Scoped]
#[Bind(Support\AgentSwitchReader::class)]
interface AgentSwitchReader
{
    /**
     * The switches of the agent; none for a native agent, which has none.
     *
     * @param  AgentContract  $agent
     * @return Option<AgentSwitchesData>
     */
    public function switchesOf(AgentContract $agent): Option;
}
