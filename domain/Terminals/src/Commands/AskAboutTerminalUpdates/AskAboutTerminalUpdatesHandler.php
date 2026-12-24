<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskAboutTerminalUpdates;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Generator;

#[Handles(AskAboutTerminalUpdatesCommand::class)]
final readonly class AskAboutTerminalUpdatesHandler extends CommandHandler
{
    public function __construct(private TerminalUpdateLog $terminals) {}

    /**
     * Requests the question, which the terminal gets with the answer to its next sign.
     *
     * @param  AskAboutTerminalUpdatesCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, TerminalUpdateChanged, mixed, TerminalChat>
     */
    public function handle(AskAboutTerminalUpdatesCommand $command, TerminalChat $terminalChat): Generator
    {
        foreach ($this->terminals->stateOf($terminalChat->driver_run_id) as $state) {
            $this->terminals->note($terminalChat->driver_run_id, $state->asked());

            yield TerminalUpdateChanged::of($terminalChat);
        }

        return $terminalChat;
    }
}
