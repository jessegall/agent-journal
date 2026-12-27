<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Http\Requests\ReportMachineRequest;
use Domain\Terminals\Support\IdleMachineWaiter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

/**
 * Gives a worker its status when the machine's key still works.
 */
final readonly class ReportMachineController
{
    public function __construct(private CommandBus $commands, private IdleMachineWaiter $idle) {}

    /**
     * Uses the machine key alone, without a browser session.
     */
    public function __invoke(ReportMachineRequest $request): JsonResponse
    {
        $key = $request->bearerToken();

        if ($key === null || preg_match('/\A[a-f0-9]{64}\z/', $key) !== 1) {
            return $this->refused();
        }

        $reading = $request->reading();
        $command = new ReportMachineCommand($request->machineId(), $key, $reading);

        try {
            $reply = $this->commands->dispatch($command);

            if ($request->boolean('wait')) {
                $reply = $this->idle->wait($command, $reply);
            }
        } catch (ModelNotFoundException|MachineRefused) {
            return $this->refused();
        }

        return new JsonResponse($reply);
    }

    /**
     * The same answer for a wrong key, a removed machine or an unknown id.
     */
    private function refused(): JsonResponse
    {
        return new JsonResponse(['message' => __('terminals.machines.key_refused')], JsonResponse::HTTP_UNAUTHORIZED);
    }
}
