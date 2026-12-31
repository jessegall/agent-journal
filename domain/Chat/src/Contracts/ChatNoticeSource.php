<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Dto\ChatNotice;

/**
 * Says what the user has to do before the agent of a chat can go on, or while it does, shown above the chat with the
 * command that does it.
 */
interface ChatNoticeSource
{
    /**
     * What the chat with the agent says; none while there is nothing to do.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return Option<ChatNotice>
     */
    public function noticeOf(string $inboxId, string $agentActorId): Option;

    /**
     * Those of the chats whose notice waits until the user answers it.
     *
     * @param  array<string, list<string>>  $members  the actors in each of the chats, by its id
     * @return list<string>
     */
    public function waitingAmong(array $members): array;

    /**
     * The broadcasts after which the notice of one of the chats is another.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    public function reloadEventsOf(array $inboxIds): array;
}
