<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Policies\IntegrationAccountPolicy;

/**
 * The connected accounts of described services that belong to the owners of the actor's chats, so an agent works with
 * what its user connected without a profile naming it.
 */
final readonly class ChatOwnerAccounts
{
    public function __construct(private IntegrationAccountPolicy $policy) {}

    /**
     * The accounts the actor may use for the people its chats are for, other than its own.
     *
     * @return list<IntegrationAccount>
     */
    public function usableBy(Actor $actor): array
    {
        $accounts = IntegrationAccount::query()->described()
            ->withStatus(IntegrationAccountStatus::Connected)
            ->where('owner_actor_id', '!=', $actor->actorId())
            ->get();

        return $accounts->filter(fn (IntegrationAccount $account): bool => $this->policy->use($actor, $account))
            ->values()
            ->all();
    }
}
