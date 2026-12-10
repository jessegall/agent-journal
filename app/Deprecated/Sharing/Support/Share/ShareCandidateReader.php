<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Exceptions\SharePreviewRefused;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Sharing\Support\Share\ShareLinkedCandidate;

/**
 * What the owner may choose from before sharing: the root's card and the linked records that may be published with
 * it, each disclosable now.
 *
 * @deprecated
 */
final readonly class ShareCandidateReader
{
    /**
     * @param  list<ShareLinkedCandidate>  $linked
     */
    public function __construct(
        public ShareRecordCard $root,
        public array $linked,
    ) {}

    /**
     * The linked candidates with these record ids, as selected targets; an id that is no current candidate is left out.
     *
     * @param  string|list<string>  ...$recordIds
     * @return list<ShareSelectedTarget>
     */
    public function selection(array|string ...$recordIds): array
    {
        $flatRecordIds = IdList::flatten($recordIds);

        $selected = array_filter(
            $this->linked,
            fn (ShareLinkedCandidate $candidate) => $candidate->isAmong($flatRecordIds),
        );

        $targets = array_map(fn (ShareLinkedCandidate $candidate) => $candidate->toSelectedTarget(), $selected);

        return array_values($targets);
    }

    /**
     * The linked candidates whose link the share does not approve yet, for the owner to see as not shared yet.
     *
     * @param  string|list<string>  ...$approvedLinkIds
     * @return list<ShareLinkedCandidate>
     */
    public function notSharedYet(array|string ...$approvedLinkIds): array
    {
        $flatApprovedLinkIds = IdList::flatten($approvedLinkIds);

        $linked = collect($this->linked)
            ->reject(fn (ShareLinkedCandidate $candidate) => $candidate->isApprovedAmong($flatApprovedLinkIds))
            ->all();

        return array_values($linked);
    }

    /**
     * The record the selected target is linked from, among these candidates.
     *
     * @throws SharePreviewRefused
     */
    public function sourceOf(ShareSelectedTarget $target): RecordIdentity
    {
        foreach ($this->linked as $candidate) {
            if ($this->isRequestedLink($candidate, $target)) {
                return $candidate->source;
            }
        }

        throw SharePreviewRefused::targetGone($target->linkId);
    }

    private function isRequestedLink(
        ShareLinkedCandidate $candidate,
        ShareSelectedTarget $target,
    ): bool {
        return $candidate->linkId === $target->linkId;
    }
}
