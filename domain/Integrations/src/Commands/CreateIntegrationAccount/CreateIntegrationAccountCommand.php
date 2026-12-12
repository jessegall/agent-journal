<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;

/**
 * Creates an account that waits for its token behind a one-time code.
 */
final readonly class CreateIntegrationAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateIntegrationAccountData $data,
    ) {}
}
