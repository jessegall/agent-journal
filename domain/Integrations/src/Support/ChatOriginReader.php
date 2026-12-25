<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\KeptWork;
use Domain\Integrations\Models\ChatAccount;

/**
 * Finds the chats that decide what may be used in a chat: a chat an agent made allows what the chat it was made in allows,
 * until a user sets an account or a service there.
 */
final readonly class ChatOriginReader
{
    public function __construct(private UserChats $chats, private InboxesApi $inboxes) {}

    /**
     * Whether a user takes part in the chat.
     */
    public function hasUser(string $chatId): bool
    {
        return $this->chats->userIn($chatId)->isDefined();
    }

    /**
     * The chats of users the chat was made in, the first of them first, and the chat itself last. A chat that is gone
     * stays among them when no other is left, so it allows nothing any more.
     *
     * @param  string  $chatId
     * @param  list<string>  $seenIds  the chats that were made in this one
     * @return list<string>
     */
    public function chatsBehind(string $chatId, array $seenIds = []): array
    {
        if ($this->hasChosenService($chatId)) {
            return [$chatId];
        }

        $madeInIds = array_diff($this->inboxIdsBehind($chatId), $seenIds, [$chatId]);
        $knownIds = array_filter($madeInIds, $this->hasUser(...));

        if ($knownIds === []) {
            return [...$madeInIds, $chatId];
        }

        $behind = array_map($this->chatsBehind(?, [...$seenIds, $chatId]), array_values($knownIds));

        return array_values(array_unique([...array_merge(...$behind), $chatId]));
    }

    /**
     * The inboxes the turn counted for that made the chat; none for a chat of a user.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function inboxIdsBehind(string $chatId): array
    {
        $inboxIds = [];

        foreach ($this->inboxes->findMany(InboxFilters::all()->only($chatId), new KeptWork()) as $subject) {
            $inboxIds = [...$inboxIds, ...InboxSubject::inboxIdOf($subject)];
        }

        return $inboxIds;
    }

    /**
     * Whether the actor takes part in the chat.
     */
    public function includesActor(string $chatId, string $actorId): bool
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($chatId), new ActorIds());

        return in_array($actorId, $memberIds, true);
    }

    /**
     * Whether a user set an account in the chat.
     */
    private function hasChosenService(string $chatId): bool
    {
        return ChatAccount::query()->forChat($chatId)->chosenByUser()->exists();
    }
}
