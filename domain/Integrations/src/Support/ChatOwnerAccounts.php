<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The connected accounts of described services that belong to the owners of the actor's chats, so an agent works with
 * what its user connected without a profile naming it.
 */
final readonly class ChatOwnerAccounts
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The accounts the actor may use for the people its chats are for, other than its own.
     *
     * @param  Actor  $actor
     * @return list<IntegrationAccount>
     */
    public function usableBy(Actor $actor): array
    {
        $ownerIds = $this->inboxes->findMany(InboxFilters::forActor($actor))
            ->flatMap(static fn (InboxContract $chat): array => $chat->ownerActorId->getIterator()->getArrayCopy())
            ->reject(static fn (string $ownerId): bool => $ownerId === $actor->actorId())
            ->unique()
            ->values()
            ->all();

        return IntegrationAccount::query()->described()
            ->withStatus(IntegrationAccountStatus::Connected)
            ->whereIn('owner_actor_id', $ownerIds)
            ->get()
            ->all();
    }
}
