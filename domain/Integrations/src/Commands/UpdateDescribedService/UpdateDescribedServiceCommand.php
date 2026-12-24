<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateDescribedService;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Resources\DescribedServiceResource;

/**
 * Replaces what a described service offers with what its owner reviewed anew.
 *
 * @extends DescribedServiceCommand<DescribedServiceResource>
 */
#[InternalCommand]
final readonly class UpdateDescribedServiceCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
        public DescribedServiceData $data,
    ) {}
}
