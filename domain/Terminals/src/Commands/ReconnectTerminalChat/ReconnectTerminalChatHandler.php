<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Projects\Models\Project;
use Domain\Terminals\Models\TerminalChat;
use Generator;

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

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run.
     *
     * @param  ReconnectTerminalChatCommand  $command
     * @param  TerminalChat  $terminalChat
     * @param  Project  $project
     * @return Generator<int, AtomicCommandBatch, DriverRunResource, DriverRunResource>
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        Project $project,
    ): Generator {
        return yield $this->atomic(self::stepsOf($command, $terminalChat, $project));
    }

    /**
     * The new run of the chat's agent, working in the project, and the chat bound to it.
     *
     * @param  ReconnectTerminalChatCommand  $command
     * @param  TerminalChat  $terminalChat
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, DriverRunResource>
     */
    private static function stepsOf(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        Project $project,
    ): Generator {
        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;
        $workingFolder = $project->folderLocation();

        $run = yield new CreateDriverRunCommand(
            $terminalChat->agent_actor_id,
            $subject,
            $command->tokenHash,
            $command->driver,
            $workingFolder,
            DriverRunType::Terminal,
        );

        $runReference = new RecordReference(self::RUN_TYPE, $run->id);

        $terminalChat->reconnect($runReference, $command->proof);

        return $run;
    }
}
