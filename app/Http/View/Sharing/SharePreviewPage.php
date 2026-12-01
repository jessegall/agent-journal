<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Actors\Contracts\CurrentActor;
use App\Http\Requests\Sharing\SharePreviewPageRequest;
use App\Models\Sharing\Share;
use App\Models\Sharing\ShareMember;
use App\Models\Sharing\SharePreview;
use App\Reads\Contracts\ReadMeter;
use App\Records\Contracts\RecordResolver;
use App\Sharing\Data\RootShareData;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Support\ShareBudget;
use App\Sharing\Support\ShareLinkedCandidate;
use App\Sharing\Support\ShareScopeFinder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's preview of sharing one record: the record's linked candidates found now, each marked shared when the
 * record's live share approves its link, the owner's last open preview of it, its live share and open proposals.
 */
#[TypeScript]
final class SharePreviewPage extends Data
{
    public readonly Lazy|SharePreviewData $preview;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SharePreviewPageRequest::class)]
        public readonly SharePreviewPageRequest $request,
        #[Hidden, FromContainer(ShareScopeFinder::class)]
        public readonly ShareScopeFinder $scope,
        #[Hidden, FromContainer(ReadMeter::class)]
        public readonly ReadMeter $meter,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(RecordResolver::class)]
        public readonly RecordResolver $records,
    ) {
        $this->preview = Lazy::closure(fn () => $this->resolvePreview());
    }

    // ----------[ Resolvers ]----------

    private function resolvePreview(): SharePreviewData
    {
        $root = $this->request->shareRoot($this->records);
        $candidates = $this->scope->discover($root, ShareBudget::forPreview($this->meter));
        $live = Share::findLiveFor($root);
        $approved = $live->map(fn (Share $share) => ShareMember::resolveApprovedLinkIdsOf($share))->getOrElse([]);
        $saved = SharePreview::findOpenFor($this->actors->actor()->actorId(), $root);

        return SharePreviewData::build()
            ->rootReference($this->request->rootReference())
            ->rootTitle($candidates->root->title)
            ->candidates(array_map(
                fn (ShareLinkedCandidate $candidate) => ShareCandidateData::fromCandidate($candidate, $approved),
                $candidates->linked,
            ))
            ->savedPreview(SavedSharePreviewData::optionalOrMissing($saved->getOrElse(null)))
            ->liveShare(RootShareData::optionalOrMissing($live->getOrElse(null)))
            ->openProposals(array_map(RootShareData::fromShare(...), Share::findOpenProposalsFor($root)))
            ->finish();
    }
}
