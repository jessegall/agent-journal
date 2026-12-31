<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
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

/**
 * Shows each message that agents that are not each other's child agent write to each other, as a mark of its own in the
 * chat each of them has with its user. A message to several agents stands on one card in the chat of its writer.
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
     * Marks the message in the chats of its agents; nothing for narration or for one a user reads in its own chat.
     */
    public function handle(MessageCreated $created): void
    {
        if ($created->isNarration || $this->members->idsOf($created->inboxId) !== []) {
            return;
        }

        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($created->inboxId), new ActorIds());

        if (count($memberIds) < 2 || $this->isShownAsChild($created->inboxId)) {
            return;
        }

        foreach ($this->agentsByChat($memberIds, $created) as $chatId => $agent) {
            $this->markIn($chatId, $agent, $created);
        }
    }

    /**
     * The agent each chat shows the message for, by the id of the chat: the writer where two agents share a chat.
     *
     * @param  list<string>  $memberIds
     * @param  MessageCreated  $created
     * @return array<string, Actor>
     */
    private function agentsByChat(array $memberIds, MessageCreated $created): array
    {
        $byChat = [];

        foreach (array_map($this->actors->actorOf(...), $memberIds) as $agent) {
            foreach ($this->chatOf($agent, $created) as $chatId) {
                if ($agent->actorId() === $created->writerId) {
                    $byChat[$chatId] = $agent;
                }

                $byChat[$chatId] ??= $agent;
            }
        }

        return $byChat;
    }

    /**
     * Whether the inbox is that of a child agent, whose messages show apart; one with marks from before keeps them coming.
     */
    private function isShownAsChild(string $inboxId): bool
    {
        return $this->agents->exists(AgentFilters::givenWorkIn($inboxId))
            && ChatMark::query()->messageBoxesOf($inboxId)->doesntExist();
    }

    /**
     * Marks the message in the chat as the agent's.
     */
    private function markIn(string $chatId, Actor $agent, MessageCreated $created): void
    {
        $this->current->actingAs(
            $agent->actorId(),
            fn (): mixed => $this->commands->dispatch(new BoxMessagesCommand(
                $chatId,
                $created->inboxId,
                $created->messageId,
                self::bulkIdFor($agent, $created),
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
