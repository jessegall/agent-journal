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
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Finds the GitHub account of the chat an agent works for, as the owner of the account chose it there.
 */
#[Scoped]
final readonly class ChatGithubAccountReader
{
    public function __construct(
        private TurnChatReader $turns,
        private ChatAccountReader $chatAccounts,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The account `gh` works with: the newest that every chat of the turn opens every repository to; none when there is
     * none, or its owner left the chat.
     *
     * @param  ContainerCaller  $caller
     * @return Option<IntegrationAccount>
     */
    public function accountOf(ContainerCaller $caller): Option
    {
        $chats = $this->turns->chatsOfCaller($caller);

        $whole = array_find($this->accountsIn($chats), fn (IntegrationAccount $account): bool => $chats->limit
            ->accessOf($account->id, $this->chatAccounts->leastIn($chats->allIds(), $account))
            ->is(ChatAccountAccess::All));

        return Option::fromValue($whole);
    }

    /**
     * Every account that is on in all the chats of the turn, for some repositories or for all, the newest first.
     *
     * @param  ContainerCaller  $caller
     * @return list<IntegrationAccount>
     */
    public function accountsOf(ContainerCaller $caller): array
    {
        return $this->accountsIn($this->turns->chatsOfCaller($caller));
    }

    /**
     * Those accounts, and after them the ones somebody lent for a repository on the list of every chat of the turn.
     *
     * @param  ContainerCaller  $caller
     * @return list<IntegrationAccount>
     */
    public function accountsWithLentOf(ContainerCaller $caller): array
    {
        $chats = $this->turns->chatsOfCaller($caller);

        if ($chats->offeringIds === []) {
            return [];
        }

        $lent = array_filter(
            $this->chatAccounts->lentIn([...$chats->offeringIds, ...$chats->limitingIds]),
            static fn (IntegrationAccount $account): bool => $chats->limit->allows($account->id),
        );

        $accounts = array_column([...$this->accountsIn($chats), ...$lent], null, 'id');

        return array_values($accounts);
    }

    /**
     * Whether the chat the work began in has an account, and another chat that reached the turn does not allow it.
     */
    public function isHeldBack(ContainerCaller $caller): bool
    {
        $chats = $this->turns->chatsOfCaller($caller);

        return $this->accountsIn($chats) === [] && $this->accountsIn($chats->offeringOnly()) !== [];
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

        $listed = array_filter(
            $accounts,
            static fn (IntegrationAccount $account): bool => $chats->limit->allows($account->id),
        );

        $offered = new Collection(array_values($listed));

        return $this->chatAccounts->onAmong($chats->limitingIds, $offered)->values()->all();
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

        $accounts = IntegrationAccount::query()
            ->forOwners($memberIds)
            ->forProvider(IntegrationManifestData::GITHUB)
            ->newestNumberFirst()
            ->get();

        return $this->chatAccounts->onAmong([$chatId], $accounts)->values()->all();
    }
}
