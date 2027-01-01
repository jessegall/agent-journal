<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\DeclineImageProposal\DeclineImageProposalCommand;
use Domain\Toolkits\Data\ImageProposalData;
use Domain\Toolkits\Data\ImageProposalListData;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Policies\ToolkitImageProposalPolicy;
use Domain\Toolkits\Support\DockerfileLines;
use Domain\Toolkits\Support\LineDiff;
use Domain\Toolkits\Support\ProposalDraftReader;

/**
 * Reads the tools agents proposed, with what the viewer can do about each.
 */
final readonly class ImageProposalReader
{
    /**
     * How many proposals a page of the list holds.
     */
    private const int PAGE_SIZE = 10;

    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private ToolkitImageProposalPolicy $policy,
        private ProposalDraftReader $drafts,
    ) {}

    /**
     * The proposals of the image a user can still approve, the oldest first, as many pages of them as asked for.
     *
     * @param  ToolkitImage  $image
     * @param  int  $pages
     * @return ImageProposalListData
     */
    public function approvableOn(ToolkitImage $image, int $pages): ImageProposalListData
    {
        $shown = min($pages * self::PAGE_SIZE, QueryLimit::RECORD_LIMIT);

        $found = ToolkitImageProposal::query()->forImage($image->id)->approvable()->with('image')->oldest('id')
            ->limit($shown + 1)
            ->get();

        $items = $found->take($shown)->map($this->dataOf(...))->values()->all();

        $next = [
            'image' => $image->id,
            'proposals' => $pages + 1,
        ];

        $moreHref = Option::when($found->count() > $shown, static fn (): string => route('toolkits.images.show', $next));

        return new ImageProposalListData($items, $moreHref);
    }

    /**
     * What a user reads of the proposal before deciding.
     */
    public function dataOf(ToolkitImageProposal $proposal): ImageProposalData
    {
        $mayDecide = $this->policy->update($this->current->actor(), $proposal);
        $isOutdated = $this->isOutdated($proposal);
        $agent = $this->actors->actorOf($proposal->actor_id)->name();
        $images = implode(', ', $this->drafts->imageNamesOf($proposal->asResource()));
        $label = $proposal->toolkit_key->isDefined() ? 'change_label' : 'label';
        $holdsOtherSigns = DockerfileLines::holdsOtherSigns($proposal->lines);

        return new ImageProposalData(
            __("toolkits.proposal.{$label}").' · '.$proposal->name,
            LineDiff::between($proposal->lines, $proposal->approved_lines),
            __('toolkits.proposal.check', ['command' => $proposal->check]),
            __('toolkits.proposal.asked_by', ['agent' => $agent]),
            __('toolkits.proposal.images', ['images' => $images]),
            __('toolkits.proposal.available'),
            __('toolkits.proposal.downloads'),
            $proposal->reason,
            Option::when($holdsOtherSigns, static fn (): string => __('toolkits.proposal.signs')),
            Option::when($isOutdated, static fn (): string => __('toolkits.proposal.changed')),
            $this->actionWhen($mayDecide && $proposal->isApprovable() && ! $isOutdated, 'approve', ApproveImageProposalCommand::class, $proposal),
            $this->actionWhen($mayDecide && $proposal->isWaiting(), 'decline', DeclineImageProposalCommand::class, $proposal),
        );
    }

    /**
     * Whether the image or the toolkit changed since the waiting proposal was made.
     */
    private function isOutdated(ToolkitImageProposal $proposal): bool
    {
        if (! $proposal->isWaiting()) {
            return false;
        }

        return ! $this->drafts->isCurrent($proposal->asResource(), $proposal->image->asResource());
    }

    /**
     * The button that runs the command; none when the viewer can't press it.
     *
     * @param  bool  $isOffered
     * @param  string  $words
     * @param  class-string<Command>  $command
     * @param  ToolkitImageProposal  $proposal
     * @return Option<PageActionData>
     */
    private function actionWhen(
        bool $isOffered,
        string $words,
        string $command,
        ToolkitImageProposal $proposal,
    ): Option {
        if (! $isOffered) {
            return new None();
        }

        return new Some(PageActionData::ofCommand(__("toolkits.proposal.{$words}"), $command, $proposal->id));
    }
}
