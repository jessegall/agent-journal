<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateDescribedAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Makes a connected account of a service the actor described with a spec or an MCP address and reviewed.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class CreateDescribedAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public DescribedServiceData $data) {}
}
