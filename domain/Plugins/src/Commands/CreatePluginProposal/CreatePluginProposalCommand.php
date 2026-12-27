<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CreatePluginProposal;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Commands\PluginProposalCommand;
use Domain\Plugins\Data\CreatePluginProposalData;

/**
 * An agent proposes to install or update a plugin, for its user to approve.
 */
final readonly class CreatePluginProposalCommand extends PluginProposalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreatePluginProposalData $data) {}
}
