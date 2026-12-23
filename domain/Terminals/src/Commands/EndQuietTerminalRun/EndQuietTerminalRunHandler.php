<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndQuietTerminalRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(EndQuietTerminalRunCommand::class)]
final readonly class EndQuietTerminalRunHandler extends CommandHandler
{
    /**
     * Ends the chat's run when its terminal is gone for good now; one renewed or reconnected meanwhile goes on.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, EndDriverRunCommand, mixed, TerminalChat>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        if ($terminalChat->isGoneAt(now())) {
            yield new EndDriverRunCommand($terminalChat->driver_run_id);
        }

        return $terminalChat;
    }
}
