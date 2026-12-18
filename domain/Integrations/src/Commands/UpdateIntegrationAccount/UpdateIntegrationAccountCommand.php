<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Connects a waiting account with the token its one-time code comes with.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
final readonly class UpdateIntegrationAccountCommand extends IntegrationAccountCommand implements InternalCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public UpdateIntegrationAccountData $data,
    ) {}
}
