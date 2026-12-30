<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Override;

/**
 * An agent was updated.
 */
readonly class AgentUpdated implements AgentChangeEvent, AgentEvent, ChoosesItsGroups
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  bool  $isShownInChats  false for a change the chats of the agent show nothing of
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $name,
        public bool $isShownInChats = true,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return $group !== AgentChangeEvent::class || $this->isShownInChats;
    }
}
