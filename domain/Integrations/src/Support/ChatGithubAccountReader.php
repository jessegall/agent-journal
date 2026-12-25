<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Finds the GitHub account of the chat an agent works for, as the owner of the account chose it there.
 */
final readonly class ChatGithubAccountReader
{
    public function __construct(
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The account the agent may work with in the chat its run or process began in; none when none is on there, none once
     * its owner left the chat, and none once a chat that does not allow it reached the turn.
     *
     * @param  ContainerCaller  $caller
     * @return Option<IntegrationAccount>
     */
    public function accountOf(ContainerCaller $caller): Option
    {
        return Option::fromValue($this->accountsIn($this->turns->chatsOfCaller($caller))[0] ?? null);
    }

    /**
     * The account a user chose in the chat the work began in, while every chat of the turn allows it.
     *
     * @param  ContainerCaller  $caller
     * @return Option<IntegrationAccount>
     */
    public function chosenOf(ContainerCaller $caller): Option
    {
        $chats = $this->turns->chatsOfCaller($caller);

        $chosen = array_find(
            $this->accountsIn($chats),
            fn (IntegrationAccount $account): bool => array_any(
                $chats->offeringIds,
                $this->chatAccounts->isChosenIn(?, $account),
            ),
        );

        return Option::fromValue($chosen);
    }

    /**
     * Whether the chat the work began in has an account, and another chat that reached the turn does not allow it.
     */
    public function isHeldBack(ContainerCaller $caller): bool
    {
        $chats = $this->turns->chatsOfCaller($caller);

        return $this->accountsIn($chats) === [] && $this->accountsIn(new TurnChats($chats->offeringIds)) !== [];
    }

    /**
     * The accounts an agent may work with in a turn that counts for the chats and that can sign in to GitHub, each once.
     *
     * @param  TurnChats  $chats
     * @return list<IntegrationAccount>
     */
    public function accountsFor(TurnChats $chats): array
    {
        return array_values(array_filter($this->accountsIn($chats), self::canClone(...)));
    }

    /**
     * The accounts that are on in every chat of the turn, each once, the newest first.
     *
     * @param  TurnChats  $chats
     * @return list<IntegrationAccount>
     */
    private function accountsIn(TurnChats $chats): array
    {
        $accounts = [];

        foreach ($chats->offeringIds as $chatId) {
            foreach ($this->accountsOnIn($chatId) as $account) {
                $accounts[$account->id] = $account;
            }
        }

        return array_values(array_filter($accounts, $this->chatAccounts->isOnIn($chats->limitingIds, ?)));
    }

    /**
     * Whether the account can still sign in to GitHub.
     */
    private static function canClone(IntegrationAccount $account): bool
    {
        return $account->canClone();
    }

    /**
     * The accounts of who takes part in the chat that are on there.
     *
     * @param  string  $chatId
     * @return list<IntegrationAccount>
     */
    private function accountsOnIn(string $chatId): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($chatId), new ActorIds());

        return IntegrationAccount::query()
            ->forOwners($memberIds)
            ->forProvider(IntegrationManifestData::GITHUB)
            ->newestNumberFirst()
            ->get()
            ->filter($this->chatAccounts->isOnIn([$chatId], ?))
            ->values()
            ->all();
    }
}
