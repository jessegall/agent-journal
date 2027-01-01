<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ProposeImageTool;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\ProposeImageToolData;
use Domain\Toolkits\Jobs\DockImageProposal;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Support\ProposalDraftReader;
use Generator;

#[Handles(ProposeImageToolCommand::class)]
final readonly class ProposeImageToolHandler extends CommandHandler
{
    public function __construct(private ProposalDraftReader $drafts) {}

    /**
     * Keeps the proposal and shows its card. Nothing goes into the catalogue or the image.
     *
     * @param  Actor  $actor
     * @param  ToolkitImage  $image
     * @param  ProposeImageToolData  $data
     * @return Generator<int, DockImageProposal, mixed, ToolkitImageProposal>
     */
    public function handle(Actor $actor, ToolkitImage $image, ProposeImageToolData $data): Generator
    {
        $draft = $this->drafts->draftOf($image->asResource(), $data->tool(), $data->reason);
        $proposal = ToolkitImageProposal::create($actor, $draft);

        yield new DockImageProposal($proposal->id);

        return $proposal;
    }
}
