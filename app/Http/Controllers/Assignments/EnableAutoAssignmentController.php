<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assignments;

use App\Assignments\Commands\EnableAutoAssignment\EnableAutoAssignmentCommand;
use App\Assignments\Data\AutoAssignmentChangeData;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Assignments\ChangeAutoAssignmentRequest;
use App\Http\Resolvers\Assignments\AutoAssignmentInputResolver;
use Illuminate\Http\JsonResponse;

/**
 * Turns an actor's auto-assignment of one type on with candidates and size, against the revision the caller read.
 */
final readonly class EnableAutoAssignmentController
{
    #[Dispatches(EnableAutoAssignmentCommand::class)]
    public function __invoke(
        ChangeAutoAssignmentRequest $request,
        AutoAssignmentInputResolver $input,
        CommandBus $commands,
    ): JsonResponse {
        $command = $request->enableCommand($input->resolve());

        return new JsonResponse(AutoAssignmentChangeData::of($commands->run($command)));
    }
}
