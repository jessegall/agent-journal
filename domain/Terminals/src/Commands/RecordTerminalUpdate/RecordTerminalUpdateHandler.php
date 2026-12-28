<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalUpdate;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Generator;

#[Handles(RecordTerminalUpdateCommand::class)]
final readonly class RecordTerminalUpdateHandler extends CommandHandler
{
    public function __construct(private TerminalUpdateLog $terminals) {}

    /**
     * Keeps how the terminal stands now for its chat, which shows it again.
     *
     * @param  RecordTerminalUpdateCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, TerminalUpdateChanged, mixed, TerminalChat>
     */
    public function handle(RecordTerminalUpdateCommand $command, TerminalChat $terminalChat): Generator
    {
        $this->terminals->note($terminalChat->driver_run_id, $command->state);

        yield TerminalUpdateChanged::of($terminalChat->asResource());

        return $terminalChat;
    }
}
