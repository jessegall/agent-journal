<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Assignments\Data\AssignmentResultData;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\RetireAgentRequest;
use App\Support\AssignmentHolderReader;
use Illuminate\Http\JsonResponse;

/**
 * Retires an agent for good and answers with every record it released.
 *
 * @deprecated
 */
final readonly class RetireAgentController
{
    #[DispatchesCommand(RetireAgentCommand::class)]
    public function __invoke(RetireAgentRequest $request, CommandBus $commands): JsonResponse
    {
        $change = $commands->run(new RetireAgentCommand($request->agentId()))->get();

        $assignmentResultData = AssignmentResultData::of(
            $change,
            new AssignmentHolderReader([]),
        );

        return new JsonResponse(
            $assignmentResultData,
        );
    }
}
