<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Models\TerminalChat;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    /**
     * The record type of a driver run.
     */
    private const string RUN_TYPE = 'driver_run';

    public function __construct(private CommandBus $commands, private ProjectsApi $projects) {}

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run.
     */
    public function handle(ReconnectTerminalChatCommand $command, TerminalChat $terminalChat): DriverRun
    {
        $workingFolder = $this->projects->workingFolderOf($command->projectId);
        $inboxSubject = InboxSubject::of($terminalChat->inbox_id);

        $run = $this->commands->dispatch(new CreateDriverRunCommand(
            $terminalChat->agent_actor_id,
            $inboxSubject,
            $command->tokenHash,
            $command->driver,
            $workingFolder,
            DriverRunType::Terminal,
        ));

        $runReference = new RecordReference(self::RUN_TYPE, $run->id);

        $terminalChat->reconnect($runReference, $command->proof);

        return DriverRun::query()->whereKey($run->id)->sole();
    }
}
