<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationChange;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationChangeCommand;
use Domain\Integrations\Data\CreateIntegrationChangeData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationChangeResource;

/**
 * Prepares a change at a service for the owner of its account to allow.
 *
 * @extends IntegrationChangeCommand<IntegrationChangeResource>
 */
#[InternalCommand]
final readonly class CreateIntegrationChangeCommand extends IntegrationChangeCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public CreateIntegrationChangeData $data,
    ) {}
}
