<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskTerminalRunToLeave;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\WantedStarts;
use Generator;

#[Handles(AskTerminalRunToLeaveCommand::class)]
final readonly class AskTerminalRunToLeaveHandler extends CommandHandler
{
    public function __construct(private WantedStarts $wanted) {}

    /**
     * Notes that the run is to end, and stops its turn when asked to.
     *
     * @param  AskTerminalRunToLeaveCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, StopDriverRunCommand, mixed, TerminalChatResource>
     */
    public function handle(AskTerminalRunToLeaveCommand $command, TerminalChat $terminalChat): Generator
    {
        $terminalChat->wantBack();

        if ($terminalChat->is_wanted_back) {
            $this->wanted->askToLeave($terminalChat->driver_run_id);

            if ($command->stopsTurn) {
                yield new StopDriverRunCommand($terminalChat->driver_run_id);
            }
        }

        return $terminalChat->asResource();
    }
}
