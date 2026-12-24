<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateDescribedService;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Resources\DescribedServiceResource;

/**
 * Connects a service the actor described with a spec or an MCP address and reviewed.
 *
 * @extends DescribedServiceCommand<DescribedServiceResource>
 */
#[InternalCommand]
final readonly class CreateDescribedServiceCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public DescribedServiceData $data) {}
}
