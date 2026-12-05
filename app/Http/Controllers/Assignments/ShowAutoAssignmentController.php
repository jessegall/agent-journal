<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Http\Resolvers\Assignments\AutoAssignmentStatusResolver;
use Illuminate\Http\JsonResponse;

/**
 * Shows where an actor's auto-assignment of one type stands now, for a caller allowed to read it.
 */
final readonly class ShowAutoAssignmentController
{
    public function __invoke(AutoAssignmentStatusResolver $status): JsonResponse
    {
        return new JsonResponse($status->resolve());
    }
}
