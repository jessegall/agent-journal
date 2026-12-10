<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Connects a waiting account with the token its one-time code comes with.
 */
final readonly class UpdateIntegrationAccountCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public UpdateIntegrationAccountData $data,
    ) {}
}
