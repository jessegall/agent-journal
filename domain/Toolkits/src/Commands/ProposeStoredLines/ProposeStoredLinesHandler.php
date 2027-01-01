<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ProposeStoredLines;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Dto\ImageProposalDraft;
use Domain\Toolkits\Jobs\DockImageProposal;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Generator;
use Spatie\LaravelData\Optional;

/**
 * Proposes the lines of one stored step as its author's, once for each image.
 */
#[Handles(ProposeStoredLinesCommand::class)]
final readonly class ProposeStoredLinesHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * The proposal of the step's lines for the image.
     *
     * @param  ProposeStoredLinesCommand  $command
     * @param  ToolkitImage  $image
     * @return Generator<int, DockImageProposal, mixed, ToolkitImageProposal>
     */
    public function handle(ProposeStoredLinesCommand $command, ToolkitImage $image): Generator
    {
        $entry = ToolkitEntry::query()->withKeys([$command->stepKey])->firstOrFail();
        $step = $entry->frozenAt($command->version);
        // Lines nobody is recorded for are put forward as of whoever has the step.
        $writer = $entry->authorOf($command->version)->orElse($entry->actor_id->map(strval(...)));
        $author = $this->actors->actorOf($writer->get());
        // The step names its commands; the check of a tool is only shown for one that is saved.
        $check = (string) array_key_first($step->stepExports());
        $tool = CustomToolData::new($step->name, $step->stepLines(), $check, new Optional());
        $digest = ToolkitDigest::of(['lines' => $tool->lines]);
        $reason = __('toolkits.proposal.stored_reason');

        $draft = new ImageProposalDraft($image->id, $tool, $reason, $digest, isStored: true);

        $proposal = ToolkitImageProposal::createStored($author, $draft);

        if ($proposal->wasRecentlyCreated) {
            yield new DockImageProposal($proposal->id);
        }

        return $proposal;
    }
}
