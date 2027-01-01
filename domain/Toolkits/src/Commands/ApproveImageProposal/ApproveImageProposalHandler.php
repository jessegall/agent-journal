<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ApproveImageProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\Concerns\WritesCustomTool;
use Domain\Toolkits\Jobs\UndockImageProposal;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Support\ProposalDraftReader;
use Generator;

/**
 * Saves exactly the tool the user saw, as the agent's own.
 */
#[Handles(ApproveImageProposalCommand::class)]
final readonly class ApproveImageProposalHandler extends CommandHandler
{
    use WritesCustomTool;

    public function __construct(
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private ProposalDraftReader $drafts,
        private ActorResolver $actors,
    ) {}

    /**
     * Saves the tool and puts its toolkit in the image; refused when either changed since it was proposed.
     *
     * @param  Actor  $actor
     * @param  ToolkitImageProposal  $proposal
     * @return Generator<int, UndockImageProposal, mixed, ToolkitImageProposal>
     */
    public function handle(Actor $actor, ToolkitImageProposal $proposal): Generator
    {
        $proposal->approve($actor);

        // Stored lines stand in the catalogue already; the approval alone lets them run.
        if ($proposal->is_stored) {
            yield new UndockImageProposal($proposal->id);

            return $proposal;
        }

        $tool = $this->drafts->currentToolOf($proposal->asResource(), $proposal->image->asResource());
        $image = $proposal->image;
        $author = $this->actors->actorOf($proposal->actor_id);
        $toolkit = $this->writeTool($author, $tool, $this->drafter, $this->reviewer);

        $image->addToolkit($toolkit);

        yield new UndockImageProposal($proposal->id);

        return $proposal;
    }
}
