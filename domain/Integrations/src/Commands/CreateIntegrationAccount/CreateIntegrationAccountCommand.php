<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Creates an account that waits for its token behind a one-time code.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class CreateIntegrationAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateIntegrationAccountData $data,
    ) {}
}
