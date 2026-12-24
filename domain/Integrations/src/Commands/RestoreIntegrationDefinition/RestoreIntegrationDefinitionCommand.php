<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreIntegrationDefinition;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Undoes the newest version of an integration: the version before it comes back as a new one.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class RestoreIntegrationDefinitionCommand extends IntegrationAccountCommand implements
    AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public RestoreIntegrationDefinitionData $data,
    ) {}
}
