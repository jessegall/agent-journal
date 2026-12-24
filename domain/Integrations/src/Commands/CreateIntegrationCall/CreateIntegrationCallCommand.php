<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationCall;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationCallResource;

/**
 * Keeps that an agent called an action of an integration, and what came of it.
 *
 * @extends IntegrationAccountCommand<IntegrationCallResource>
 */
#[InternalCommand]
final readonly class CreateIntegrationCallCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public CreateIntegrationCallData $data,
    ) {}
}
