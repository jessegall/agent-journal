<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Preview\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Sharing\SharePreviewPageRequest;
use App\Records\Contracts\RecordRegistry;
use App\Resolvers\Sharing\SharePreviewResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Concerns\DiscoversShareScope;
use App\Sharing\Data\RootShareData;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Models\Share;
use App\Sharing\Support\Share\ShareBudget;
use App\Sharing\Support\Share\ShareLinkedCandidate;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Reads\Contracts\ReadMeter;
use App\Support\RecordReference;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The owner's preview of sharing the record the page names: its linked candidates found now, each marked shared when
 * the record's live share approves its link, the owner's last open preview of it, its live share and open proposals.
 *
 * @extends PageDataResolver<SharePreviewData>
 */
#[Scoped]
final class SharePreviewDataResolver extends PageDataResolver
{
    use DiscoversShareScope;

    public function __construct(
        private readonly SharePreviewPageRequest $request,
        private readonly ShareRecordRegistry $shareRecords,
        private readonly ReadMeter $meter,
        private readonly CurrentActor $actors,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): SharePreviewData
    {
        $root = $this->records->identify(RecordReference::parse($this->request->rootReference()));
        $candidates = $this->discoverShareScope($root, ShareBudget::forPreview($this->meter));
        $live = Option::fromValue(Share::query()->ofRoot($root)->liveNow()->newestFirst()->first());
        $approved = $live->map(fn (Share $share) => $share->approvedLinkIds())->getOrElse([]);
        $saved = SharePreviewResolver::openFor($this->actors->actor()->actorId(), $root)->resolve();

        $candidateData = array_map(
            fn (ShareLinkedCandidate $candidate) => ShareCandidateData::fromCandidate($candidate, $approved),
            $candidates->linked,
        );

        return SharePreviewData::from([
            'rootReference' => $this->request->rootReference(),
            'rootTitle' => $candidates->root->title,
            'candidates' => $candidateData,
            'savedPreview' => SavedSharePreviewData::optionalOrMissing($saved->getOrElse(null)),
            'liveShare' => RootShareData::optionalOrMissing($live->getOrElse(null)),
            'openProposals' => ShareResolver::openProposalsFor($root)->resolve(),
        ]);
    }
}
