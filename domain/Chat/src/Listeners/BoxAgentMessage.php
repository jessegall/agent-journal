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
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Shows what agents write to each other as a box in the chat each of them has with its user. One box holds the messages
 * until something is written in the chat below it; the next message then starts a new box.
 */
final readonly class BoxAgentMessage
{
    /**
     * How many inboxes of an agent are looked through for its chat with a user.
     */
    private const int CHATS_READ = 20;

    public function __construct(
        private InboxesApi $inboxes,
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
        $memberIds = $this->inboxes->memberActorIds($created->inboxId);

        if (count($memberIds) < 2 || $this->hasUser($memberIds)) {
            return;
        }

        foreach (array_map($this->actors->actorOf(...), $memberIds) as $agent) {
            foreach ($this->chatOf($agent, $created) as $chatId) {
                $this->boxIn($chatId, $agent, $created);
            }
        }
    }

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
            ->filter(fn (string $inboxId): bool => $isWriter && $this->hasUser($this->inboxes->memberActorIds($inboxId)));

        if ($working->isDefined()) {
            return $working;
        }

        $boxed = $this->boxedChatOf($agent, $created->inboxId);

        return $boxed->isDefined() ? $boxed : $this->lastChatOf($agent);
    }

    /**
     * @return Option<string>
     */
    private function boxedChatOf(Actor $agent, string $inboxId): Option
    {
        return ChatMark::query()
            ->messageBoxesOf($inboxId)
            ->where('actor_id', $agent->actorId())
            ->latest('id')
            ->option()
            ->map(static fn (ChatMark $box): string => $box->inbox_id);
    }

    /**
     * @return Option<string>
     */
    private function lastChatOf(Actor $agent): Option
    {
        $chats = $this->inboxes->findMany(InboxFilters::forActor($agent)->withMembers()->limit(self::CHATS_READ));

        return Option::fromValue($chats->first(fn (InboxContract $chat): bool => $this->hasUser($chat->memberActorIds())))
            ->map(static fn (InboxContract $chat): string => $chat->id);
    }

    /**
     * @param  list<string>  $actorIds
     */
    private function hasUser(array $actorIds): bool
    {
        return array_any(array_map($this->actors->actorOf(...), $actorIds), new UserActorType()->includes(...));
    }
}
