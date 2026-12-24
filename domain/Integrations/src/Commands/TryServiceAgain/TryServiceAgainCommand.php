<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\TryServiceAgain;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Resources\IntegrationCallResource;

/**
 * Reads something from a service that gave no answer, to see whether it does now.
 *
 * @extends DescribedServiceCommand<IntegrationCallResource>
 */
#[PageCommand]
#[Policy(DescribedService::class, Authorize::Update)]
final readonly class TryServiceAgainCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
    ) {}
}
