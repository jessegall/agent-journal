<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Assignments\Data\AutoAssignmentStatusData;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Http\Pages\Resolver;
use App\Http\Requests\Assignments\ShowAutoAssignmentRequest;

/**
 * The status of the requested automatic assignment.
 *
 * @extends Resolver<AutoAssignmentStatusData>
 */
final class AutoAssignmentStatusResolver extends Resolver
{
    public function __construct(
        private readonly ShowAutoAssignmentRequest $request,
        private readonly AutoAssignmentRepository $assignments,
    ) {}

    public function resolve(): AutoAssignmentStatusData
    {
        return AutoAssignmentStatusData::of($this->assignments->status($this->request->key()));
    }
}
