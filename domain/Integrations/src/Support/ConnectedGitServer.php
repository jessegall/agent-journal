<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Contracts\ConnectedService;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The Git server an account signs in to, which goes by its address.
 */
final readonly class ConnectedGitServer implements ConnectedService
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameFor(IntegrationAccount $account): string
    {
        return $account->repositoryHost();
    }

    /**
     * It is connected from the start, as it was tried before the account was made.
     */
    #[Override]
    public function readinessOf(IntegrationAccount $account): IntegrationReadiness
    {
        return IntegrationReadiness::Connected;
    }
}
