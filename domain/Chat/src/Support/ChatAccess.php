<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Decides who may see a chat: its members alone. A conversation of agents alone has no user among them, and opens from
 * the chat of one of them.
 */
final readonly class ChatAccess
{
    public function __construct(private CurrentActor $current, private AgentsApi $agents) {}

    /**
     * Whether the acting user may see a chat with these members.
     *
     * @param  list<string>  $memberIds
     * @return bool
     */
    public function isOpenTo(array $memberIds): bool
    {
        if (in_array($this->current->actor()->actorId(), $memberIds, true)) {
            return true;
        }

        return $this->agents->findMany(AgentFilters::forActors($memberIds))->count() === count($memberIds);
    }
}
