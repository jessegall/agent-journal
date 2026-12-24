<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseIntegrationProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationProposalCommand;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Resources\IntegrationProposalResource;

/**
 * Denies a proposed integration, so nothing of it is saved.
 *
 * @extends IntegrationProposalCommand<IntegrationProposalResource>
 */
#[PageCommand]
#[Policy(IntegrationProposal::class, Authorize::Update)]
final readonly class RefuseIntegrationProposalCommand extends IntegrationProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationProposal::class)]
        public string $proposalId,
    ) {}
}
