<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Commands\Assign\AssignCommand;
use App\Assignments\Contracts\AssigneeSource;
use App\Assignments\Data\AssignmentResultData;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Assignments\AssignRecordRequest;
use Illuminate\Http\JsonResponse;

/**
 * Gives one record to a holder. A plain 200: an agent's call is a POST because its body is signed.
 *
 * @deprecated
 */
final readonly class AssignRecordController
{
    #[DispatchesCommand(AssignCommand::class)]
    public function __invoke(
        AssignRecordRequest $request,
        CommandBus $commands,
        AssigneeSource $assignees,
    ): JsonResponse {
        $assignmentChange = $commands->run(new AssignCommand($request->recipient(), $request->record()))->get();

        return new JsonResponse(
            AssignmentResultData::withHolders($assignmentChange, $assignees),
        );
    }
}
