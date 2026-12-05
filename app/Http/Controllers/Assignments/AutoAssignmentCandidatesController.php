<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Http\Resolvers\Assignments\AutoAssignmentCandidatesResolver;
use Illuminate\Http\JsonResponse;

/**
 * Lists the candidate sets a record type may be drawn from, with their labels.
 */
final readonly class AutoAssignmentCandidatesController
{
    public function __invoke(AutoAssignmentCandidatesResolver $candidates): JsonResponse
    {
        return new JsonResponse($candidates->resolve());
    }
}
