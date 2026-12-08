<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Dtos\ApprovedPair;
use App\Processes\Models\SegmentRun;
use App\Shell\ActiveRuleSet;

/**
 * The active approved pair of a segment's operation: its approved declaration, the contract and the proven reader.
 */
final readonly class ApprovedPairFinder
{
    public function __construct(private ActiveRuleSet $rules) {}

    /**
     * The approved pair of the segment's operation, or none when it is no check with an approved proven reader.
     *
     * @return list<ApprovedPair>
     */
    public function pairOf(SegmentRun $segment): array
    {
        $approved = $this->rules->approvedFor($segment->operation);

        if ($this->hasNoReaderApproval($approved)) {
            return [];
        }

        $readerRevisionId = $approved[0]->reader_approvals->items()[0]->readerRevisionId;
        $proposal = $approved[0]->proposalRevision->proposal;
        $proposal->assertHasShellRequest();
        $reader = $proposal->shellRequest->getReaderRevision($readerRevisionId);

        return [new ApprovedPair($approved[0], $approved[0]->payload->contracts[0], $reader)];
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
