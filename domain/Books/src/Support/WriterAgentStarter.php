<?php

declare(strict_types=1);

namespace Domain\Books\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Starts the agent that writes a new book with a message of whoever made the book.
 */
final readonly class WriterAgentStarter
{
    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Whether the actor is an agent, which can be started.
     */
    public function isAgent(string $actorId): bool
    {
        return $this->agents->exists(AgentFilters::forActors($actorId));
    }

    /**
     * Sends the agent the prompt in the chat it has with the maker alone; opened when they have none.
     */
    public function start(string $agentId, Actor $maker, string $prompt): void
    {
        $filters = InboxFilters::shownTo($maker)
            ->withAnyOf([$agentId])
            ->withNobodyBut([$maker->actorId(), $agentId])
            ->lastWrittenFirst();

        $chatId = $this->inboxes->findFirst($filters)->map(static fn (InboxContract $chat): string => $chat->id);

        $this->inboxes->send($chatId->getOrElse($agentId), $prompt);
    }
}
