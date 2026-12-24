<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Contracts\ConnectedService;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * A service that ships with the journal and follows its checked file.
 */
final readonly class ShippedService implements ConnectedService
{
    public function __construct(private IntegrationRegistry $services) {}

    /**
     * The name in the file; its key when no checked file offers it now.
     */
    #[Override]
    public function nameFor(IntegrationAccount $account): string
    {
        return $this->services->find($account->provider)
            ->map(static fn (IntegrationManifestData $service): string => $service->name)
            ->getOrElse($account->provider);
    }

    /**
     * How far the account is under the file it was connected with; changed once that file grants it no longer.
     */
    #[Override]
    public function readinessOf(IntegrationAccount $account): IntegrationReadiness
    {
        return $account->approvedService()
            ->map($account->readinessUnder(...))
            ->getOrElse(IntegrationReadiness::Changed);
    }
}
