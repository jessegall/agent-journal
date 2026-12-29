<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Commands\BoxMessages\BoxMessagesCommand;
use Domain\Chat\Entries\BulkMessageReader;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Shows what agents that are not each other's child agent write to each other as a box in the chat each of them has
 * with its user. One box holds the messages until something is written in the chat below it; the next message then
 * starts a new box. A message to several agents stands on one card in the chat of its writer, and is closed by that.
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
        private ChatMemberCache $members,
        private BulkMessageReader $bulkMessages,
    ) {}

    /**
     * Starts a box in the chats that need one; nothing for a message a user can read in its own chat.
     */
    public function handle(MessageCreated $created): void
    {
        if ($this->members->idsOf($created->inboxId) !== []) {
            return;
        }

        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($created->inboxId), new ActorIds());

        if (count($memberIds) < 2 || $this->isShownAsChild($created->inboxId)) {
            return;
        }

        foreach (array_map($this->actors->actorOf(...), $memberIds) as $agent) {
            foreach ($this->chatOf($agent, $created) as $chatId) {
                $this->boxIn($chatId, $agent, $created);
            }
        }
    }

    /**
     * Whether the inbox is that of a child agent, whose messages show apart; one that had a box before keeps its boxes.
     */
    private function isShownAsChild(string $inboxId): bool
    {
        return $this->agents->exists(AgentFilters::givenWorkIn($inboxId))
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
        $bulkId = self::bulkIdFor($agent, $created);

        if ($bulkId->isEmpty() && $this->hasOpenBox($chatId, $created->inboxId)) {
            return;
        }

        $this->current->actingAs(
            $agent->actorId(),
            fn (): mixed => $this->commands->dispatch(new BoxMessagesCommand(
                $chatId,
                $created->inboxId,
                $created->messageId,
                $bulkId,
            )),
        );
    }

    /**
     * What the message has in common with those to other agents, in the chat of its writer; none for its reader, to
     * whom it is a message like any other.
     *
     * @param  Actor  $agent
     * @param  MessageCreated  $created
     * @return Option<string>
     */
    private static function bulkIdFor(Actor $agent, MessageCreated $created): Option
    {
        return $created->bulkId->filter(static fn (): bool => $agent->actorId() === $created->writerId);
    }

    /**
     * Whether the newest box of the inbox in the chat still takes a message: it stands in the chat itself, with nothing
     * written below it.
     */
    private function hasOpenBox(string $chatId, string $inboxId): bool
    {
        return ChatMark::query()
            ->inInbox($chatId)
            ->messageBoxesOf($inboxId)
            ->latest('id')
            ->option()
            ->filterNot(static fn (ChatMark $box): bool => $box->standsOnCard())
            ->filterNot($this->isWrittenBelow(...))
            ->isDefined();
    }

    /**
     * Whether the user or the agent wrote in the chat since the box came.
     */
    private function isWrittenBelow(ChatMark $box): bool
    {
        $below = MessageFilters::inInbox($box->inbox_id)->after(ChronologicalPosition::of($box))->first(1);

        return $this->inboxes->messageExists($below);
    }

    /**
     * The chat with a user in which the messages of the agent show: the one with the card of a message to several
     * agents, the one its writer works in, the one that already shows them, or the one it used last; none for an agent
     * without one, such as a child agent.
     *
     * @param  Actor  $agent
     * @param  MessageCreated  $created
     * @return Option<string>
     */
    private function chatOf(Actor $agent, MessageCreated $created): Option
    {
        $isWriter = $agent->actorId() === $created->writerId;
        $card = $this->bulkMessages->chatIdOf(self::bulkIdFor($agent, $created));

        if ($card->isDefined()) {
            return $card;
        }

        $working = $this->currentInbox->id()
            ->filter(static fn (): bool => $isWriter)
            ->filter(fn (string $id): bool => $this->inboxes->exists(InboxFilters::all()->withUsers()->only($id)));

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
