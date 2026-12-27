<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Core\Agents\Contracts\AgentContract;

/**
 * Says whether the program of an agent already runs on what was chosen for it, before the program reports that itself.
 */
interface GivenChoiceSource
{
    /**
     * Whether the program was given the model and the effort chosen for the agent.
     */
    public function hasChoice(AgentContract $agent): bool;

    /**
     * The broadcasts after which the agent of the chat may have been given another choice.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function reloadEventsOf(string $inboxId): array;
}
