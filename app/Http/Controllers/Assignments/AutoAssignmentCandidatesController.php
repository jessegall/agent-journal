<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Data\CandidatesDefinitionData;
use App\Http\Requests\Assignments\AutoAssignmentCandidatesRequest;
use Illuminate\Http\JsonResponse;

/**
 * Lists the candidate sets a record type may be drawn from, with their labels.
 */
final readonly class AutoAssignmentCandidatesController
{
    public function __invoke(AutoAssignmentCandidatesRequest $request, AssignmentProviders $providers): JsonResponse
    {
        $definitions = $providers->candidates($request->assignableType());

        return new JsonResponse(array_map(CandidatesDefinitionData::of(...), $definitions));
    }
}
