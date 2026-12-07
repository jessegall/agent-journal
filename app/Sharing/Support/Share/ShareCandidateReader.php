<?php

declare(strict_types=1);

namespace App\Sharing\Support\Share;

use App\Sharing\Exceptions\SharePreviewRefused;
use App\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Support\Data\RecordIdentity;
use App\Support\ShareRecordCard;

/**
 * What the owner may choose from before sharing: the root's card and the linked records that may be published with
 * it, each disclosable now.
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
     * @param  list<string>  $recordIds
     * @return list<ShareSelectedTarget>
     */
    public function selection(array $recordIds): array
    {
        $selected = array_filter($this->linked, fn (ShareLinkedCandidate $candidate) => $candidate->isAmong($recordIds));

        $targets = array_map(fn (ShareLinkedCandidate $candidate) => $candidate->toSelectedTarget(), $selected);

        return array_values($targets);
    }

    /**
     * The linked candidates whose link the share does not approve yet, for the owner to see as not shared yet.
     *
     * @param  list<string>  $approvedLinkIds
     * @return list<ShareLinkedCandidate>
     */
    public function notSharedYet(array $approvedLinkIds): array
    {
        $linked = collect($this->linked)->reject(fn (ShareLinkedCandidate $candidate) => $candidate->isApprovedAmong($approvedLinkIds))->all();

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
        \App\Sharing\Support\Share\ShareLinkedCandidate $candidate,
        \App\Sharing\Support\Share\Data\ShareSelectedTarget $target,
    ): bool
    {
        return $candidate->linkId === $target->linkId;
    }
}
