<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use App\Engine\Drivers\Dto\AgentChoice;

/**
 * What an agent may run on by what it works by, for a part of the journal that says that.
 */
interface AgentChoiceSource
{
    /**
     * The choice of the agent with those it may take instead; none for an agent this source says nothing about.
     *
     * @param  string  $actorId
     * @return Option<AgentChoice>
     */
    public function choiceOf(string $actorId): Option;
}
