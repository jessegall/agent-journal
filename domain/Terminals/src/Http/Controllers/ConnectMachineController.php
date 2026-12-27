<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Http\Requests\ConnectMachineRequest;
use Domain\Terminals\Models\Machine;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

/**
 * Registers the key of a machine that has an open line and confirmed the connection.
 */
final readonly class ConnectMachineController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Gives the machine its journal id or refuses the expired line.
     */
    public function __invoke(ConnectMachineRequest $request): JsonResponse
    {
        $code = $request->code();
        $data = $request->connection();

        try {
            $machine = Machine::query()->withOpenCode($code)->option()->getOrThrow(MachineRefused::lineExpired());
            $result = $this->commands->dispatch(new ConnectMachineCommand($machine->id, $code, $data));
        } catch (ModelNotFoundException) {
            return $this->expired();
        } catch (MachineRefused $refused) {
            if ($refused->refusal === 'line_expired') {
                return $this->expired();
            }

            return new JsonResponse(['message' => $refused->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        return new JsonResponse($result, JsonResponse::HTTP_CREATED);
    }

    /**
     * The answer for a guessed, used, expired or cancelled connection line.
     */
    private function expired(): JsonResponse
    {
        return new JsonResponse(['message' => __('terminals.machines.line_expired')], JsonResponse::HTTP_GONE);
    }
}
