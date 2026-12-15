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
use Domain\Projects\Models\Project;
use Domain\Terminals\Models\TerminalChat;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    /**
     * The subject of a run that works in a project, before the project's id.
     */
    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    /**
     * The record type of a driver run.
     */
    private const string RUN_TYPE = 'driver_run';

    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run.
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        Project $project,
    ): DriverRun {
        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;
        $workingFolder = $project->folderLocation();

        $run = $this->commands->dispatch(new CreateDriverRunCommand(
            $terminalChat->agent_actor_id,
            $subject,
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
