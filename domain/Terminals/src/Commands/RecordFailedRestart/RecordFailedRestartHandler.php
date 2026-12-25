<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordFailedRestart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Generator;

#[Handles(RecordFailedRestartCommand::class)]
final readonly class RecordFailedRestartHandler extends CommandHandler
{
    public function __construct(private TerminalUpdateLog $terminals) {}

    /**
     * Keeps the reason for the chat, which shows it with the command that opens the terminal.
     *
     * @param  RecordFailedRestartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, TerminalUpdateChanged, mixed, TerminalChat>
     */
    public function handle(RecordFailedRestartCommand $command, TerminalChat $terminalChat): Generator
    {
        $this->terminals->noteFailedRestart($terminalChat->driver_run_id, $command->failure);

        yield TerminalUpdateChanged::of($terminalChat->asResource());

        return $terminalChat;
    }
}
