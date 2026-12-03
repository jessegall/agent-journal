<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Inboxes\Models\InboxMember;
use App\Records\Models\AssignmentRecord;
use App\Records\Models\ClaimAuthorization;
use App\Support\Assign\Assignment;

/**
 * The current claims on records of one type whose proofs still hold: the claims, their proofs and the assignments the
 * proofs stand on are each read once, and every proof is judged in memory.
 */
final readonly class ProvedClaims
{
    /**
     * @param  list<string>  $recordIds
     * @return array<string, Assignment>
     */
    public function validClaimsOn(string $type, array $recordIds): array
    {
        if ($recordIds === []) {
            return [];
        }

        $claims = AssignmentRecord::findForRecords($type, $recordIds);
        $proofs = ClaimAuthorization::findForClaims(array_map(fn (AssignmentRecord $claim) => $claim->id, $claims));

        $proofList = array_values($proofs);
        $sourceIds = array_map(fn (ClaimAuthorization $proof) => $proof->sourceIds(), $proofList);

        $ids = array_merge(...$sourceIds);

        $liveHolders = AssignmentRecord::resolveHoldersOf($ids);

        $proofInboxMemberIds = array_map(fn (ClaimAuthorization $proof) => $proof->inbox_member_id, $proofList);
        $inboxMemberIds = array_values(array_filter($proofInboxMemberIds));

        $activeMemberIds = InboxMember::resolveActiveIdsAmong($inboxMemberIds);

        $valid = [];

        foreach ($claims as $claim) {
            $assignment = $claim->toAssignment;
            $proof = $proofs[$claim->id] ?? null;

            if ($proof?->isValidAgainst($assignment->holder(), $liveHolders, $activeMemberIds) === true) {
                $valid[$assignment->record->id] = $assignment;
            }
        }

        return $valid;
    }
}
