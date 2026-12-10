<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Deletes an account; a listener erases its sealed token.
 */
final readonly class DeleteIntegrationAccountCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(IntegrationAccount::class)]
        public string $accountId,
    ) {}
}
