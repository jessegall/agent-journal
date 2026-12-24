<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreIntegrationDefinition;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Resources\DescribedServiceResource;

/**
 * Undoes the newest version of an integration: the version before it comes back as a new one.
 *
 * @extends DescribedServiceCommand<DescribedServiceResource>
 */
#[PageCommand]
#[Policy(DescribedService::class, Authorize::Update)]
final readonly class RestoreIntegrationDefinitionCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
        public RestoreIntegrationDefinitionData $data,
    ) {}
}
