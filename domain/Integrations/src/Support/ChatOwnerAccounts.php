<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The connected accounts of described services that belong to the owners of the actor's chats, so an agent works with
 * what its user connected without a profile naming it.
 */
final readonly class ChatOwnerAccounts
{
    public function __construct(private InboxesApi $inboxes, private UserChats $userChats) {}

    /**
     * The described services the actor may use for the people its chats are for, other than its own, each with its account.
     *
     * @param  Actor  $actor
     * @return list<DescribedService>
     */
    public function usableBy(Actor $actor): array
    {
        return DescribedService::query()
            ->forAccounts($this->accountsFor($actor)->withStatus(IntegrationAccountStatus::Connected))
            ->byName()
            ->get()
            ->values()
            ->all();
    }

    /**
     * Whether the account is of someone a chat of the actor is for, and used in that chat.
     */
    public function includes(Actor $actor, IntegrationAccount $account): bool
    {
        return $this->accountsFor($actor)->whereKey($account->id)->exists();
    }

    /**
     * The accounts of the people the actor's chats are for, other than its own. One that is used in one chat counts for
     * who is in that chat, and for a subagent whose work is shown there.
     *
     * @param  Actor  $actor
     * @return ModelQuery<IntegrationAccount>
     */
    private function accountsFor(Actor $actor): ModelQuery
    {
        $chats = $this->inboxes->findMany(InboxFilters::forActor($actor));
        $shownIds = iterator_to_array($this->userChats->shownFor($actor->actorId(), new None()));

        $ownerIds = $chats
            ->flatMap(static fn (InboxContract $chat): array => iterator_to_array($chat->ownerActorId))
            ->reject(static fn (string $ownerId): bool => $ownerId === $actor->actorId())
            ->unique()
            ->values()
            ->all();

        return IntegrationAccount::query()
            ->forOwners($ownerIds)
            ->usedInOneOf(array_values([...$chats->pluck('id'), ...$shownIds]));
    }
}
