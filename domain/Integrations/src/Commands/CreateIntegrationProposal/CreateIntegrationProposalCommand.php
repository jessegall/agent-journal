<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationProposal;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationProposalCommand;
use Domain\Integrations\Data\CreateIntegrationProposalData;

/**
 * Proposes an integration for the user of the acting agent to approve.
 *
 * @extends IntegrationProposalCommand<array<string, mixed>>
 */
#[InternalCommand]
final readonly class CreateIntegrationProposalCommand extends IntegrationProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateIntegrationProposalData $data) {}
}
