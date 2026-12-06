<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Commands\UnassignRecord\UnassignRecordCommand;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Data\AssignmentResultData;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Assignments\UnassignRecordRequest;
use Illuminate\Http\JsonResponse;

/**
 * Releases one record from the holder it is expected to have. A plain 200: an agent's call is a POST because its body
 * is signed.
 */
final readonly class UnassignRecordController
{
    #[DispatchesCommand(UnassignRecordCommand::class)]
    public function __invoke(
        UnassignRecordRequest $request,
        CommandBus $commands,
        AssigneeRepository $assignees,
    ): JsonResponse {
        $assignmentChange = $commands->run(new UnassignRecordCommand($request->record(), $request->expected()))->get();

        return new JsonResponse(
            AssignmentResultData::withHolders($assignmentChange, $assignees),
        );
    }
}
