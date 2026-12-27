<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Jobs\ResumeAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalRunStarter;
use Generator;

#[Handles(ReconnectTerminalChatCommand::class)]
final readonly class ReconnectTerminalChatHandler extends CommandHandler
{
    public function __construct(private TerminalRunStarter $runs) {}

    /**
     * Makes the new run and binds the chat to it in one transaction, and gives back the run; the agent gets its
     * instructions as they are now, as an update of the journal may have changed them, and its child agents go on.
     *
     * @param  ReconnectTerminalChatCommand  $command
     * @param  TerminalChat  $terminalChat
     * @param  ProjectContract  $project
     * @return Generator<int, PublishAgentFilesCommand|ResumeAgents, mixed, DriverRun>
     */
    public function handle(
        ReconnectTerminalChatCommand $command,
        TerminalChat $terminalChat,
        ProjectContract $project,
    ): Generator {
        $run = $this->runs->start(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $command->tokenHash,
            $command->driver,
            $project,
            $terminalChat->is_in_copy,
        );

        $terminalChat->reconnect($run, $command->proof);

        yield new PublishAgentFilesCommand([$terminalChat->agent_actor_id]);
        yield new ResumeAgents($terminalChat->agent_actor_id);

        return $run;
    }
}
