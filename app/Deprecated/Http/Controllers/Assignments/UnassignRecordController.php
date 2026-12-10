<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Assignments;

use App\Deprecated\Assignments\Commands\Unassign\UnassignCommand;
use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Assignments\Data\AssignmentResultData;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Assignments\UnassignRecordRequest;
use Illuminate\Http\JsonResponse;

/**
 * Releases one record from the holder it is expected to have. A plain 200: an agent's call is a POST because its body
 * is signed.
 *
 * @deprecated
 */
final readonly class UnassignRecordController
{
    #[DispatchesCommand(UnassignCommand::class)]
    public function __invoke(
        UnassignRecordRequest $request,
        CommandBus $commands,
        AssigneeSource $assignees,
    ): JsonResponse {
        $assignmentChange = $commands->run(new UnassignCommand($request->expected(), $request->record()))->get();

        return new JsonResponse(
            AssignmentResultData::withHolders($assignmentChange, $assignees),
        );
    }
}
