<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The agents associated with a chat and the chat where each agent's work belongs.
 */
#[Scoped]
#[Bind(ChatAgentReader::class)]
interface ChatAgents
{
    /**
     * The member agents of the chat, newest first.
     *
     * @param  string  $inboxId
     * @return Collection<string, AgentContract>
     */
    public function membersIn(string $inboxId): Collection;

    /**
     * Agents started directly in the chat.
     *
     * @param  string  $inboxId
     * @return Collection<string, covariant AgentContract>
     */
    public function startedIn(string $inboxId): Collection;

    /**
     * The main agents whose oldest chat with a user is this chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function homeMainActorIds(string $inboxId): array;

    /**
     * The home chat for each named agent, with an empty option for an agent without one.
     *
     * @param  list<string>  $actorIds
     * @return array<string, Option<string>>
     */
    public function homeInboxIdsOf(array $actorIds): array;
}
