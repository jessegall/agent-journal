<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewConnectCode;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Gives a waiting account a new one-time code once the one it had ran out.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class RenewConnectCodeCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
    ) {}
}
