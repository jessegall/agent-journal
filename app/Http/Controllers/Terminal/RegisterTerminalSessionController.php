<?php

declare(strict_types=1);

namespace App\Http\Controllers\Terminal;

use App\Agents\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Enums\CommandEntry;
use App\Bus\Contracts\JournalCommands;
use App\Http\Requests\Terminal\RegisterTerminalSessionRequest;
use App\Projects\Exceptions\ProjectFolderRefused;
use Illuminate\Http\JsonResponse;

/**
 * Registers a new terminal agent for a linked folder's launcher and answers the session it runs as.
 */
final readonly class RegisterTerminalSessionController
{
    #[Dispatches(RegisterTerminalSessionCommand::class)]
    public function __invoke(RegisterTerminalSessionRequest $request, JournalCommands $commands): JsonResponse
    {
        $registration = new RegisterTerminalSessionCommand(
            $request->hostMachineFolder()->id,
            $request->hostCommand(),
            $request->agentName(),
            $request->terminalName(),
            $request->tokenDigest(),
            $request->model(),
            $request->effort(),
        );

        try {
            $sessionId = $commands->runAsJournal(CommandEntry::TerminalLink, 'terminal registration', $registration);
        } catch (ProjectFolderRefused) {
            return new JsonResponse(['code' => 'folder_unlinked'], 410);
        }

        return new JsonResponse(['session' => $sessionId], 200, ['Cache-Control' => 'no-store']);
    }
}
