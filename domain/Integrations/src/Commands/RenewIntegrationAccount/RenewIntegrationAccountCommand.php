<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewIntegrationAccount;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Approves the reads of a connected account with a fresh token of the same identity.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
final readonly class RenewIntegrationAccountCommand extends IntegrationAccountCommand implements InternalCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public RenewIntegrationAccountData $data,
    ) {}
}
