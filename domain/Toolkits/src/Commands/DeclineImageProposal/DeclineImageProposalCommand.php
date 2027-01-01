<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeclineImageProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Data\DeclineImageProposalData;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;

/**
 * A user declines the lines an agent proposed.
 *
 * @extends Command<ToolkitImageProposalResource>
 */
#[PageCommand]
#[Policy(ToolkitImageProposal::class, Authorize::Update)]
final readonly class DeclineImageProposalCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImageProposal::class)]
        public string $proposalId,
        public DeclineImageProposalData $data,
    ) {}
}
