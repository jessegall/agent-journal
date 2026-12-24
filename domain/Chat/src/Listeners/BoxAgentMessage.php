<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Commands\CreateMessageBox\CreateMessageBoxCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Shows what agents that are not each other's subagent write to each other as a box in the chat each of them has with its user. One box holds the messages
 * until something is written in the chat below it; the next message then starts a new box.
 */
final readonly class BoxAgentMessage
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentUserChat $userChat,
        private AgentsApi $agents,
        private ActorResolver $actors,
        private CurrentInbox $currentInbox,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Starts a box in the chats that need one; nothing for a message a user can read in its own chat.
     */
    public function handle(MessageCreated $created): void
    {
        $memberIds = $this->membersIn($created->inboxId);

        if (count($memberIds) < 2
            || new UserActorType()->includesAnyOf($memberIds)
            || $this->isShownAsSubagent($created->inboxId)) {
            return;
        }

        foreach (array_map($this->actors->actorOf(...), $memberIds) as $agent) {
            foreach ($this->chatOf($agent, $created) as $chatId) {
                $this->boxIn($chatId, $agent, $created);
            }
        }
    }

    /**
     * Whether the inbox is that of a subagent, whose messages show apart; one that had a box before keeps its boxes.
     */
    private function isShownAsSubagent(string $inboxId): bool
    {
        return $this->agents->findFirst(AgentFilters::givenWorkIn($inboxId))->isDefined()
            && ChatMark::query()->messageBoxesOf($inboxId)->doesntExist();
    }

    /**
     * Starts a box for the message in the chat, unless its newest box can still take it.
     *
     * @param  string  $chatId
     * @param  Actor  $agent
     * @param  MessageCreated  $created
     * @return void
     */
    private function boxIn(string $chatId, Actor $agent, MessageCreated $created): void
    {
        $box = ChatMark::query()->inInbox($chatId)->messageBoxesOf($created->inboxId)->latest('id')->option();

        if ($box->filterNot($this->isWrittenBelow(...))->isDefined()) {
            return;
        }

        $this->current->actingAs(
            $agent->actorId(),
            fn (): mixed => $this->commands->dispatch(new CreateMessageBoxCommand(
                $chatId,
                $created->inboxId,
                $created->messageId,
            )),
        );
    }

    /**
     * Whether the user or the agent wrote in the chat since the box came.
     */
    private function isWrittenBelow(ChatMark $box): bool
    {
        $below = MessageFilters::inInbox($box->inbox_id)->after(ChronologicalPosition::of($box))->first(1);

        return $this->inboxes->messageHeaders($below)->isNotEmpty();
    }

    /**
     * The chat with a user in which the messages of the agent show: the one its writer works in, the one that already
     * shows them, or the one it used last; none for an agent without one, such as a subagent.
     *
     * @param  Actor  $agent
     * @param  MessageCreated  $created
     * @return Option<string>
     */
    private function chatOf(Actor $agent, MessageCreated $created): Option
    {
        $isWriter = $agent->actorId() === $created->writerId;

        $working = $this->currentInbox->id()
            ->filter(
                fn (string $id): bool => $isWriter && new UserActorType()->includesAnyOf($this->membersIn($id)),
            );

        if ($working->isDefined()) {
            return $working;
        }

        $boxed = $this->boxedChatOf($agent, $created->inboxId);

        if ($boxed->isDefined()) {
            return $boxed;
        }

        return $this->userChat->of($agent);
    }

    /**
     * The actors in the chat. An inbox that is gone has no members.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function membersIn(string $inboxId): array
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        return Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);
    }

    /**
     * The chat that holds the agent's newest box for the inbox; none when no chat has one.
     *
     * @param  Actor  $agent
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function boxedChatOf(Actor $agent, string $inboxId): Option
    {
        return ChatMark::query()
            ->messageBoxesOf($inboxId)
            ->forActor($agent)
            ->latest('id')
            ->option()
            ->map(static fn (ChatMark $box): string => $box->inbox_id);
    }
}
