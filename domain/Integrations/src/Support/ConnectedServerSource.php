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
 * The Git servers an agent may know of beside GitHub: those of the accounts that are on in the chats its turn is for, or
 * that somebody lent to one of those chats.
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
        $accounts = array_merge(...array_map($this->accountsIn(...), $chats->offeringIds));
        $servers = array_map(static fn (IntegrationAccount $found): string => $found->repositoryHost(), $accounts);

        sort($servers);

        return array_values(array_unique($servers));
    }

    /**
     * The accounts at Git servers that are on in the chat, and those somebody lent to it.
     *
     * @param  string  $chatId
     * @return list<IntegrationAccount>
     */
    private function accountsIn(string $chatId): array
    {
        $lentIds = array_column($this->chatAccounts->lentIn([$chatId]), 'id');

        return IntegrationAccount::query()
            ->onGitServers()
            ->forOwnersOrIds($this->memberIdsOf($chatId), $lentIds)
            ->get()
            ->filter(fn (IntegrationAccount $found): bool => in_array($found->id, $lentIds, true)
                || $this->chatAccounts->isOnIn([$chatId], $found))
            ->values()
            ->all();
    }

    /**
     * Who takes part in the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function memberIdsOf(string $chatId): array
    {
        return $this->inboxes->findMany(InboxFilters::all()->withMembers()->only($chatId))
            ->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds())
            ->unique()
            ->values()
            ->all();
    }
}
