<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Commands\Unassign\UnassignCommand;
use App\Assignments\Contracts\AssigneeSource;
use App\Assignments\Data\AssignmentResultData;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Assignments\UnassignRecordRequest;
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
