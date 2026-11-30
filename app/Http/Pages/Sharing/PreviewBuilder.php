<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Sharing\Preview as SharePreviewPageData;
use App\Web\Creation\SurfaceContext;

use App\Actors\Contracts\CurrentActor;
use App\Http\Requests\Sharing\SharePreviewPageRequest;
use App\Models\Sharing\Share;
use App\Models\Sharing\ShareMember;
use App\Models\Sharing\SharePreview;
use App\Reads\Contracts\ReadMeter;
use App\Reads\PageFormRequests;
use App\Records\Contracts\RecordResolver;
use App\Sharing\Data\RootShareData;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Support\ShareBudget;
use App\Sharing\Support\ShareLinkedCandidate;
use App\Sharing\Support\ShareScopeFinder;
use App\Web\Creation\Contracts\ContextPageBuilder;

/**
 * The owner's share preview page: the root's candidates found now, each marked shared when the root's live share
 * approves its link, and the owner's last open preview of the root.
 */
final readonly class PreviewBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private ShareScopeFinder $scope,
        private ReadMeter $meter,
        private CurrentActor $actors,
        private RecordResolver $records,
        private SharePreviewsShow $layout,
    ) {}

    public function build(SurfaceContext $context): SharePreviewPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(SharePreviewPageRequest::class, $visit);

        $root = $input->shareRoot($this->records);
        $candidates = $this->scope->discover($root, ShareBudget::forPreview($this->meter));

        $live = Share::findLiveFor($root);

        $approved = $live->map(
            fn (Share $share) => ShareMember::resolveApprovedLinkIdsOf($share),
        )->getOrElse([]);

        $saved = SharePreview::findOpenFor($this->actors->actor()->actorId(), $root);

        $preview = SharePreviewData::build()
            ->rootReference($input->rootReference())
            ->rootTitle($candidates->root->title)
            ->candidates(
                array_map(
                    fn (ShareLinkedCandidate $candidate) => ShareCandidateData::fromCandidate($candidate, $approved),
                    $candidates->linked,
                ),
            )
            ->savedPreview(SavedSharePreviewData::optionalOrMissing($saved->getOrElse(null)))
            ->liveShare(RootShareData::optionalOrMissing($live->getOrElse(null)))
            ->openProposals(array_map(RootShareData::fromShare(...), Share::findOpenProposalsFor($root)))
            ->finish();

        return SharePreviewPageData::build()->shown($this->layout->of($preview))->finish();
    }
}
