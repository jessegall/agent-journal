<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Tests\Support\Attributes\WritesRecords;

/**
 * Leaves lines of an agent in the catalogue and on an image with no approval behind them.
 */
trait StoresAgentLines
{
    use ProposesImageTools;

    /**
     * A tool of the agent's lines in the catalogue that no proposal approved.
     */
    #[WritesRecords('Lines of agents were saved without a proposal before approval was asked.')]
    private function storeLinesOfTheAgent(Actor $agent, ToolkitImageResource $image): void
    {
        $proposal = $this->propose($agent, $image);

        $this->dispatch(new ApproveImageProposalCommand($proposal->id));

        ToolkitImageProposal::query()->delete();
    }
}
