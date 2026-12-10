<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Access\Exceptions\ClassificationUnavailable;
use App\Deprecated\Processes\Dtos\ApprovedPair;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;

/**
 * The active approved pair of a segment's operation: its approved declaration, the contract and the proven reader. The
 * class using it takes what ResolvesProjectRules names.
 *
 * @deprecated
 */
trait FindsApprovedPairs
{
    use ResolvesProjectRules;

    /**
     * The approved pair of the segment's operation, or none when it is no check with an approved proven reader.
     *
     * @return list<ApprovedPair>
     *
     * @throws ClassificationUnavailable
     */
    private function approvedPairOf(SegmentRun $segment): array
    {
        $approved = $this->approvedRevisionsFor($segment->operation);

        if ($this->hasNoReaderApproval($approved)) {
            return [];
        }

        $revision = $approved[0];
        $readerRevisionId = $revision->reader_approvals->items()[0]->readerRevisionId;
        $proposal = $revision->proposalRevision->proposal;
        $proposal->assertHasShellRequest();
        $reader = $proposal->shellRequest->getReaderRevision($readerRevisionId);

        return [new ApprovedPair($revision, $revision->payload->contracts[0], $reader)];
    }

    /**
     * @param  array<array-key, mixed>  $approved
     *
     * @phpstan-assert-if-false !=array{} $approved
     */
    private function hasNoReaderApproval(array $approved): bool
    {
        return $approved === []
            || $approved[0]->payload->contracts === []
            || $approved[0]->reader_approvals->items() === [];
    }
}
