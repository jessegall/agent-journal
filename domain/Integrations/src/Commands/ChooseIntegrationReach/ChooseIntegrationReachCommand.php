<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseIntegrationReach;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Data\ChooseIntegrationReachData;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Resources\DescribedServiceResource;

/**
 * Has an integration used in the chat it was set up in, or in every chat of its owner.
 *
 * @extends DescribedServiceCommand<DescribedServiceResource>
 */
#[PageCommand]
#[Policy(DescribedService::class, Authorize::Update)]
final readonly class ChooseIntegrationReachCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
        public ChooseIntegrationReachData $data,
    ) {}
}
