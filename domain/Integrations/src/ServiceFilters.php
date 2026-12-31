<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * Which connected services to read.
 *
 * @extends ResourceFilters<IntegrationAccount>
 */
final readonly class ServiceFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * The services of the user that are connected, which are those they could give an agent.
     */
    public static function connectedBy(string $userActorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->forOwners([$userActorId])
            ->withStatus(IntegrationAccountStatus::Connected)
            ->loadingDescribedService());
    }
}
