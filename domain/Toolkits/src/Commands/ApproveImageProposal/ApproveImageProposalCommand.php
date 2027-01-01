<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ApproveImageProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;

/**
 * A user approves the lines an agent proposed, which saves the tool and puts it in the image.
 *
 * @extends Command<ToolkitImageProposalResource>
 */
#[Atomic]
#[PageCommand]
#[PasswordRequired('toolkits.proposal.approve_title')]
#[Policy(ToolkitImageProposal::class, Authorize::Update)]
final readonly class ApproveImageProposalCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitImageProposal::class)]
        public string $proposalId,
    ) {}
}
