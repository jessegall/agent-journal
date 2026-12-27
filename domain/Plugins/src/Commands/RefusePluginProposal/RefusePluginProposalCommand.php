<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RefusePluginProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Commands\PluginProposalCommand;
use Domain\Plugins\Models\PluginProposal;

/**
 * An owner refuses the plugin an agent proposed, and what came with it goes: both, or neither.
 */
#[Atomic]
#[PageCommand]
#[Policy(PluginProposal::class, Authorize::Update)]
final readonly class RefusePluginProposalCommand extends PluginProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(PluginProposal::class)]
        public string $proposalId,
    ) {}
}
