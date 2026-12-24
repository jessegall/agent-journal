<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Integrations\Models\DescribedService;

/**
 * Who may use or change a described service: the same people as the account it signs in with.
 */
final class DescribedServicePolicy
{
    public function __construct(private IntegrationAccountPolicy $accounts) {}

    /**
     * Whether the actor may read what the service offers and use it.
     */
    public function use(Actor $actor, DescribedService $service): bool
    {
        return $this->accounts->use($actor, $service->account);
    }

    /**
     * Whether the actor may change what the service offers and where it is used.
     */
    public function update(Actor $actor, DescribedService $service): bool
    {
        return $this->accounts->update($actor, $service->account);
    }
}
