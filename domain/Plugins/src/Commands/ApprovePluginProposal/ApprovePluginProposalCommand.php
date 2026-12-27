<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApprovePluginProposal;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Commands\PluginProposalCommand;
use Domain\Plugins\Models\PluginProposal;

/**
 * An owner approves the release a proposal is about, and brings it to the project of the agent: both, or neither.
 */
#[Atomic]
#[PageCommand]
#[Policy(PluginProposal::class, Authorize::Update)]
final readonly class ApprovePluginProposalCommand extends PluginProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $proposalId
     * @param  int  $seenRevision  the grant revision of the project the owner saw
     * @param  Option<string>  $checkoutId  the folder it works in when it is new there; none for the linked folder
     */
    public function __construct(
        #[Target(PluginProposal::class)]
        public string $proposalId,
        public int $seenRevision = 0,
        public Option $checkoutId = new None(),
    ) {}
}
