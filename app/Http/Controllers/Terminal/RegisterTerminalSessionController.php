<?php

declare(strict_types=1);

namespace App\Http\Controllers\Terminal;

use App\Agents\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Http\Requests\Terminal\RegisterTerminalSessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * Registers a new terminal agent for a linked folder's launcher and answers the session it runs as.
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

        $registered = $commands->runAsJournal(CommandEntry::TerminalLink, 'terminal registration', $registration)->get();

        return new JsonResponse($registered, 200, ['Cache-Control' => 'no-store']);
    }
}
