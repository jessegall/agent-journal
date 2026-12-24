<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Finds the GitHub account of the chat an agent works for, as the owner of the account chose it there.
 */
final readonly class ChatGithubAccountReader
{
    public function __construct(
        private TurnChatReader $turns,
        private ChatLimits $limits,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The account the agent may work with in the chat its run or process began in; none without a choice, none once its
     * owner left the chat, and none once a chat that does not allow it reached the turn.
     *
     * @param  ContainerCaller  $caller
     * @return Option<IntegrationAccount>
     */
    public function accountOf(ContainerCaller $caller): Option
    {
        return Option::fromValue($this->accountsIn($this->turns->chatsOfCaller($caller))[0] ?? null);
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
     * The accounts chosen in the chats that offer theirs, each once, that every other chat of the turn allows.
     *
     * @param  TurnChats  $chats
     * @return list<IntegrationAccount>
     */
    private function accountsIn(TurnChats $chats): array
    {
        $accounts = [];

        foreach ($chats->offeringIds as $chatId) {
            foreach ($this->accountIn($chatId) as $account) {
                $accounts[$account->id] = $account;
            }
        }

        return array_values(array_filter($accounts, $this->limits->allow(?, $chats->limitingIds)));
    }

    /**
     * Whether the account can still sign in to GitHub.
     */
    private static function canClone(IntegrationAccount $account): bool
    {
        return $account->canClone();
    }

    /**
     * The account chosen in the chat, while its owner is still in it.
     *
     * @param  string  $inboxId
     * @return Option<IntegrationAccount>
     */
    private function accountIn(string $inboxId): Option
    {
        return ChatGithubAccount::query()->forChat($inboxId)->option()
            ->map(static fn (ChatGithubAccount $chosen): IntegrationAccount => $chosen->account)
            ->filter(fn (IntegrationAccount $account): bool => $this->inboxes->exists(
                InboxFilters::all()->only($inboxId)->withAnyOf([$account->owner_actor_id]),
            ));
    }
}
