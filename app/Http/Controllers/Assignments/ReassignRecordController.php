<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Commands\ReassignRecord\ReassignRecordCommand;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Data\AssignmentResultData;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Assignments\ReassignRecordRequest;
use Illuminate\Http\JsonResponse;

/**
 * Moves one record from the holder it is expected to have to another. A plain 200: an agent's call is a POST because
 * its body is signed.
 */
final readonly class ReassignRecordController
{
    #[DispatchesCommand(ReassignRecordCommand::class)]
    public function __invoke(
        ReassignRecordRequest $request,
        CommandBus $commands,
        AssigneeRepository $assignees,
    ): JsonResponse {
        $assignmentChange = $commands->run(new ReassignRecordCommand(
            $request->record(),
            $request->expected(),
            $request->recipient(),
        ))->get();

        return new JsonResponse(
            AssignmentResultData::withHolders($assignmentChange, $assignees),
        );
    }
}
