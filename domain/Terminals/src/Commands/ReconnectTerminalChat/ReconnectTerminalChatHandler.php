<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Jobs\ResumeSubagents;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run; the agent gets its
     * instructions as they are now, as an update of the journal may have changed them, and its subagents go on.
     *
     * @param  ReconnectTerminalChatCommand  $command
     * @param  TerminalChat  $terminalChat
     * @param  ProjectContract  $project
     * @return Generator<int, PublishAgentFilesCommand|ResumeSubagents, mixed, DriverRun>
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        ProjectContract $project,
    ): Generator {
        $createdRun = $this->commands->dispatch(new CreateDriverRunCommand(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $command->tokenHash,
            $command->driver,
            DriverRunType::Terminal,
            workingFolder: $project->folderLocation->filterNot(static fn (): bool => $terminalChat->is_in_copy),
        ));

        $run = DriverRun::query()->whereKey($createdRun->id)->firstOrFail();

        $terminalChat->reconnect($run, $command->proof);

        yield new PublishAgentFilesCommand([$terminalChat->agent_actor_id]);
        yield new ResumeSubagents($terminalChat->agent_actor_id);

        return $run;
    }
}
