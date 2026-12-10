<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Terminal;

use App\Agents\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Http\Requests\Terminal\RegisterTerminalSessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * Registers a new terminal agent for a linked folder's launcher and answers the session it runs as.
 *
 * @deprecated
 */
final readonly class RegisterTerminalSessionController
{
    #[DispatchesCommand(RegisterTerminalSessionCommand::class)]
    public function __invoke(RegisterTerminalSessionRequest $request, JournalCommandDispatcher $commands): JsonResponse
    {
        $registration = new RegisterTerminalSessionCommand(
            $request->hostMachineFolder()->project_id,
            $request->hostCommand(),
            $request->agentName(),
            $request->terminalName(),
            $request->tokenDigest(),
            $request->model(),
            $request->effort(),
        );

        $registered = $commands->run('terminal registration', $registration)->get();

        return new JsonResponse($registered, 200, ['Cache-Control' => 'no-store']);
    }
}
