<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;

/**
 * Something that keeps an agent from starting agents whatever its switch says.
 */
interface AgentStartLock
{
    /**
     * A few words on what keeps it from that; none when nothing does.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    public function reasonFor(AgentContract $agent): Option;
}
