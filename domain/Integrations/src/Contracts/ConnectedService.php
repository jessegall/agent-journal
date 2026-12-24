<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The service an account is of: it names itself and says how far the account is from being used.
 */
interface ConnectedService
{
    /**
     * The service's name, as a user of the account reads it.
     */
    public function nameFor(IntegrationAccount $account): string;

    /**
     * How far the account is from being used, while the service takes its sign-in.
     */
    public function readinessOf(IntegrationAccount $account): IntegrationReadiness;
}
