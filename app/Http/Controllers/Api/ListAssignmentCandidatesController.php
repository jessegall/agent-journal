<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Assignments\CandidatesList;
use App\Api\Assignments\ListAssignmentCandidatesPayload;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Data\CandidatesDefinitionData;

/**
 * Lists the candidate sets of one kind of record.
 */
final readonly class ListAssignmentCandidatesController
{
    public function __invoke(ListAssignmentCandidatesPayload $call, AssignmentProviders $providers): CandidatesList
    {
        $candidates = array_map(CandidatesDefinitionData::of(...), $providers->candidates($call->assignableType));

        return CandidatesList::from(['candidates' => $candidates]);
    }
}
