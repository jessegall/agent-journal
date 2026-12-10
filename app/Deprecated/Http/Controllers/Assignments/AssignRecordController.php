<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Assignments;

use App\Deprecated\Assignments\Commands\Assign\AssignCommand;
use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Assignments\Data\AssignmentResultData;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Assignments\AssignRecordRequest;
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
