<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Chat\Commands\MarkWorkMessage\MarkWorkMessageCommand;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Events\WorkMessageCreated;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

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
                    new MarkWorkMessageCommand($chatId, $created->workMessageId),
                ),
            );
        }
    }

    /**
     * The chat the agent worked for, or the one it uses with a user when that was no chat of its own.
     *
     * @param  WorkMessageCreated  $created
     * @return Option<string>
     */
    private function chatOf(WorkMessageCreated $created): Option
    {
        return InboxSubject::inboxIdOf($created->subject)
            ->filter(fn (string $id): bool => $this->inboxes->findById($id)->isDefined())
            ->filterNot(fn (string $inboxId): bool => $this->agents->exists(
                AgentFilters::givenWorkIn($inboxId),
            ))
            ->orElse($this->userChat->of($this->actors->actorOf($created->parentActorId)));
    }
}
