<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Assignments;

use App\Deprecated\Assignments\Commands\Reassign\ReassignCommand;
use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Assignments\Data\AssignmentResultData;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Assignments\ReassignRecordRequest;
use Illuminate\Http\JsonResponse;

/**
 * Moves one record from the holder it is expected to have to another. A plain 200: an agent's call is a POST because
 * its body is signed.
 *
 * @deprecated
 */
final readonly class ReassignRecordController
{
    #[DispatchesCommand(ReassignCommand::class)]
    public function __invoke(
        ReassignRecordRequest $request,
        CommandBus $commands,
        AssigneeSource $assignees,
    ): JsonResponse {
        $assignmentChange = $commands->run(new ReassignCommand($request->expected(), $request->recipient(), $request->record()))->get();

        return new JsonResponse(
            AssignmentResultData::withHolders($assignmentChange, $assignees),
        );
    }
}
