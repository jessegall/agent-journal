<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\UserReader;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\KeptWork;
use Domain\Core\Inboxes\LeftUsers;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * Finds the chats that decide what may be used in a chat: a chat an agent made allows what the chat it was made in allows,
 * until a user sets an account or a service there.
 */
final readonly class ChatOriginReader
{
    public function __construct(
        private UserChats $chats,
        private InboxesApi $inboxes,
        private UserReader $users,
        private ChatMemberMemory $members,
    ) {}

    /**
     * Whether a user takes part in the chat.
     */
    public function hasUser(string $chatId): bool
    {
        return $this->chats->userIn($chatId)->isDefined();
    }

    /**
     * The chats of users the chat was made in, the first of them first, and the chat itself last. A chat without a user
     * stays among them when no other is left, or when someone who is not in this one left it.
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
        $memberIds = $this->membersOf($chatId);
        $leftChatIds = array_filter(array_diff($madeInIds, $knownIds), $this->wasLeftByOutsider(?, $memberIds));

        return array_values(array_unique([...array_merge(...$behind), ...$leftChatIds, $chatId]));
    }

    /**
     * Whether someone who is not one of these members left the chat.
     *
     * @param  string  $chatId
     * @param  list<string>  $memberIds
     * @return bool
     */
    private function wasLeftByOutsider(string $chatId, array $memberIds): bool
    {
        return array_diff($this->leftUserIdsOf($chatId), $memberIds) !== [];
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
     * The ids of the actors taking part in the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    public function membersOf(string $chatId): array
    {
        return $this->members->idsOf($chatId);
    }

    /**
     * The users who once took part in the chat and left it, also those an actor that left worked for.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    public function leftUserIdsOf(string $chatId): array
    {
        return $this->inboxes->findMany(InboxFilters::all()->only($chatId), new LeftUsers());
    }

    /**
     * Whether a user set an account in the chat, put a repository on its list, took one off or refused a request made
     * there.
     */
    public function hasUserSetting(string $chatId): bool
    {
        return $this->hasChosenService($chatId)
            || $this->hasListedByUser($chatId)
            || ChatRepository::query()->removedIn($chatId)->exists()
            || RepositoryRequest::query()->forChat($chatId)->get()->contains(
                static fn (RepositoryRequest $request): bool => $request
                    ->repositoriesWith(RepositoryAnswer::Denied) !== [],
            );
    }

    /**
     * Whether a user put a repository on the list of the chat by itself; one that came with a project is no setting.
     */
    private function hasListedByUser(string $chatId): bool
    {
        $adderIds = ChatRepository::query()
            ->listedIn($chatId)
            ->whereNull('project_id')
            ->pluck('actor_id')
            ->unique()
            ->values()
            ->all();

        return $adderIds !== [] && $this->users->among($adderIds) !== [];
    }

    /**
     * Whether a user set an account in the chat.
     */
    private function hasChosenService(string $chatId): bool
    {
        return ChatAccount::query()->forChat($chatId)->chosenByUser()->exists();
    }
}
