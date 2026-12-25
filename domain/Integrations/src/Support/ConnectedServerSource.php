<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Core\Agents\Contracts\GitServerSource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The Git servers an agent may know of beside GitHub: those of the users in the chats its turn is for, and of the
 * accounts somebody lent to one of those chats.
 */
final readonly class ConnectedServerSource implements GitServerSource
{
    public function __construct(
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function serversFor(string $actorId, array $subjects): array
    {
        return $this->serversIn($this->turns->chatsOfCaller(new ContainerCaller($actorId, $subjects)));
    }

    /**
     * The servers of the chats a turn counts for, which alone go through the journal in it.
     *
     * @param  TurnChats  $chats
     * @return list<string>
     */
    public function serversIn(TurnChats $chats): array
    {
        $chatIds = $chats->offeringIds;
        $lent = array_map($this->lentIn(...), $chatIds);

        return IntegrationAccount::query()
            ->onGitServers()
            ->forOwnersOrIds($this->memberIdsOf($chatIds), array_merge(...$lent))
            ->get()
            ->map(static fn (IntegrationAccount $account): string => $account->repositoryHost())
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Who takes part in the chats.
     *
     * @param  list<string>  $chatIds
     * @return list<string>
     */
    private function memberIdsOf(array $chatIds): array
    {
        return $this->inboxes->findMany(InboxFilters::all()->withMembers()->only($chatIds))
            ->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The accounts whose users gave them for something on the list of the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function lentIn(string $chatId): array
    {
        return array_column($this->chatAccounts->lentIn([$chatId]), 'id');
    }
}
