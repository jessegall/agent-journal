<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Http\Resolvers\Assignments\AutoAssignmentPageResolver;
use Illuminate\Http\JsonResponse;

/**
 * Lists one actor's auto-assignments by id, a page at a time, for a caller allowed to read them.
 */
final readonly class ListAutoAssignmentsController
{
    public function __invoke(AutoAssignmentPageResolver $assignments): JsonResponse
    {
        return new JsonResponse($assignments->resolve());
    }
}
