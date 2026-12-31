<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Chat\Commands\MarkWorkMessage\MarkWorkMessageCommand;
use Domain\Chat\Entries\BulkMessageReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Events\WorkMessageCreated;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;

/**
 * Shows what an agent and its child agent write each other in the chat the agent works for.
 */
final readonly class ShowWorkMessage
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private CurrentActor $current,
        private CommandBus $commands,
        private ActorResolver $actors,
        private AgentUserChat $userChat,
        private BulkMessageReader $bulkMessages,
    ) {}

    /**
     * Puts it in the chat; nothing for an agent that works for no chat with a user, or for an end without words.
     */
    public function handle(WorkMessageCreated $created): void
    {
        if ($created->type->is(WorkMessageType::End)) {
            return;
        }

        foreach ($this->chatOf($created) as $chatId) {
            $this->current->actingAs(
                $created->parentActorId,
                fn (): mixed => $this->commands->dispatch(
                    new MarkWorkMessageCommand($chatId, $created->workMessageId, $created->bulkId),
                ),
            );
        }
    }

    /**
     * The chat with the card of a message to several agents, the one the parent worked for, or else the parent's own: the
     * one it uses with a user, or the one it was given work in.
     *
     * @param  WorkMessageCreated  $created
     * @return Option<string>
     */
    private function chatOf(WorkMessageCreated $created): Option
    {
        $card = $this->bulkMessages->chatIdOf($created->bulkId);

        if ($card->isDefined()) {
            return $card;
        }

        $chat = InboxSubject::inboxIdOf($created->subject)
            ->filter($this->chatExists(...))
            ->filterNot($this->isWorkOfOthers(?, $created->parentActorId));

        if ($chat->isDefined()) {
            return $chat;
        }

        $parent = $this->actors->actorOf($created->parentActorId);

        $userChat = $this->userChat->of($parent);

        if ($userChat->isDefined()) {
            return $userChat;
        }

        return Option::fromValue($this->workInboxesOf($created->parentActorId)->last());
    }

    /**
     * Whether work was given in the inbox, but not to the agent.
     */
    private function isWorkOfOthers(string $inboxId, string $actorId): bool
    {
        $isOwn = $this->workInboxesOf($actorId)->contains($inboxId);

        return ! $isOwn && $this->agents->exists(AgentFilters::givenWorkIn($inboxId));
    }

    /**
     * The inboxes the agent was given work in, the first given first.
     *
     * @param  string  $actorId
     * @return Collection<int, string>
     */
    private function workInboxesOf(string $actorId): Collection
    {
        return $this->agents->findAssignments(AssignmentFilters::handedTo($actorId))
            ->map(static fn (AgentAssignmentContract $work): string => $work->inboxId)
            ->values();
    }

    /**
     * Whether the inbox is still present for showing work messages.
     */
    private function chatExists(string $inboxId): bool
    {
        $filters = InboxFilters::all()->only($inboxId);

        return $this->inboxes->exists($filters);
    }
}
