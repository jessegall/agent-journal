<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Decides whether an account may be used in a turn that other chats reached too. A chat with nobody but the owner of
 * the account and their own agents allows it; one with somebody else does so only once the account is used there.
 */
final readonly class ChatLimits
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorUserReader $users,
        private ActorResolver $actors,
    ) {}

    /**
     * Whether every one of the chats allows the account.
     *
     * @param  IntegrationAccount  $account
     * @param  list<string>  $chatIds
     * @return bool
     */
    public function allow(IntegrationAccount $account, array $chatIds): bool
    {
        return array_all($chatIds, fn (string $chatId): bool => $this->isAmongOwn($account, $chatId)
            || $this->isChosenIn($account, $chatId)
            || $this->isUsedIn($account, $chatId));
    }

    /**
     * Whether only the owner of the account and the agents that work for them take part in the chat.
     */
    private function isAmongOwn(IntegrationAccount $account, string $chatId): bool
    {
        $ownIds = $this->users->idsUnder($account->owner_actor_id);

        return $this->inboxes->exists(InboxFilters::all()->only($chatId)->withNobodyBut($ownIds));
    }

    /**
     * Whether the owner of the account chose it as the GitHub account of the chat, and still takes part there.
     */
    private function isChosenIn(IntegrationAccount $account, string $chatId): bool
    {
        $owner = $this->actors->actorOf($account->owner_actor_id);

        return ChatGithubAccount::query()->forChat($chatId)->forAccount($account->id)->exists()
            && $this->inboxes->exists(InboxFilters::forActor($owner)->only($chatId));
    }

    /**
     * Whether the chat belongs to the owner of the account, and the service of the account is used there.
     */
    private function isUsedIn(IntegrationAccount $account, string $chatId): bool
    {
        $isOwnChat = $this->inboxes->exists(InboxFilters::ownedBy([$account->owner_actor_id])->only($chatId));

        $used = IntegrationAccount::query()->whereKey($account->id)->usedInOneOf([$chatId]);

        return $isOwnChat && DescribedService::query()->forAccounts($used)->exists();
    }
}
