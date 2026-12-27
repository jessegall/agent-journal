<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\LoadPluginProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Commands\PluginProposalCommand;
use Domain\Plugins\Models\PluginProposal;

/**
 * An owner has the journal load the plugin of a proposal from its address, to review it.
 */
#[PageCommand]
#[Policy(PluginProposal::class, Authorize::Update)]
final readonly class LoadPluginProposalCommand extends PluginProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(PluginProposal::class)]
        public string $proposalId,
    ) {}
}
