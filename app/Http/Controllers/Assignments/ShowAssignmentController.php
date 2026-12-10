<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Contracts\AssigneeSource;
use App\Assignments\Data\RecordHolder;
use App\Http\Requests\Assignments\ShowAssignmentRequest;
use Illuminate\Http\JsonResponse;

/**
 * Shows who holds one record, with the reference a deliberate change must name.
 *
 * @deprecated
 */
final readonly class ShowAssignmentController
{
    public function __invoke(ShowAssignmentRequest $request, AssigneeSource $assignees): JsonResponse
    {
        $record = $request->record();
        $holders = $assignees->holdersOfRecords([$record]);

        return new JsonResponse(RecordHolder::of($record, $holders->forRecord($record)));
    }
}
