<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AcceptIntegrationProposal;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationProposalCommand;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Resources\IntegrationProposalResource;

/**
 * Approves a proposed integration: saves the service as the user reviewed it and ends the proposal together.
 *
 * @extends IntegrationProposalCommand<IntegrationProposalResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class AcceptIntegrationProposalCommand extends IntegrationProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationProposal::class)]
        public string $proposalId,
        public DescribedServiceData $data,
    ) {}
}
