<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\DeclineImageProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\DeclineImageProposalData;
use Domain\Toolkits\Jobs\UndockImageProposal;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Generator;

#[Handles(DeclineImageProposalCommand::class)]
final readonly class DeclineImageProposalHandler extends CommandHandler
{
    /**
     * Ends the proposal as refused.
     *
     * @param  Actor  $actor
     * @param  ToolkitImageProposal  $proposal
     * @param  DeclineImageProposalData  $data
     * @return Generator<int, UndockImageProposal, mixed, ToolkitImageProposal>
     */
    public function handle(Actor $actor, ToolkitImageProposal $proposal, DeclineImageProposalData $data): Generator
    {
        $proposal->decline($actor, $data->why());

        yield new UndockImageProposal($proposal->id);

        return $proposal;
    }
}
