<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Finds a mark of a chat for someone who may read that chat.
 */
final readonly class ChatMarkReader
{
    public function __construct(private ChatInboxReader $inboxes) {}

    /**
     * The mark; none when it is gone or the actor may not read it.
     *
     * @param  string  $markId
     * @param  Actor  $actor
     * @return Option<ChatMark>
     */
    public function find(string $markId, Actor $actor): Option
    {
        return ChatMark::query()->whereKey($markId)->option()->flatMap($this->readableBy($actor, ?));
    }

    /**
     * The mark itself when the actor may read it in its chat.
     *
     * @param  Actor  $actor
     * @param  ChatMark  $mark
     * @return Option<ChatMark>
     */
    private function readableBy(Actor $actor, ChatMark $mark): Option
    {
        $marks = ChatMark::query()->whereKey($mark->id);

        return $this->inboxes
            ->findById($mark->inbox_id)
            ->flatMap(static fn (InboxContract $inbox): Option => $marks->readableBy($actor, $inbox)->option());
    }
}
