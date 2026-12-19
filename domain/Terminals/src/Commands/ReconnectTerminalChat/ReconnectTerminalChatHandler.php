<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Models\TerminalChat;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run.
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        ProjectContract $project,
    ): DriverRun {
        $createdRun = $this->commands->dispatch(new CreateDriverRunCommand(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $command->tokenHash,
            $command->driver,
            DriverRunType::Terminal,
            workingFolder: $project->folderLocation,
        ));

        $run = DriverRun::query()->whereKey($createdRun->id)->firstOrFail();

        $terminalChat->reconnect($run, $command->proof);

        return $run;
    }
}
