<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartLocalAgentAgain;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentLauncher;
use Generator;

#[Handles(StartLocalAgentAgainCommand::class)]
final readonly class StartLocalAgentAgainHandler extends CommandHandler
{
    public function __construct(
        private ChatAgentReader $chatAgents,
        private LocalAgentLauncher $launcher,
        private ProjectsApi $projects,
    ) {}

    /**
     * Binds the chat to a new run and starts it in the folder it worked in before.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, PublishAgentFilesCommand, mixed, TerminalChat>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        $provider = $this->chatAgents->providerOf($terminalChat->asResource());
        $project = $this->projects->findOrFailById($terminalChat->project_id);
        $previousRunId = $terminalChat->driver_run_id;
        $executionHost = $terminalChat->getDriverRun()->execution_host;

        $start = $this->launcher->openRun(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $project,
            $provider,
            $terminalChat->is_in_copy,
            $executionHost,
        );

        $terminalChat->startAgain($start->run);

        $this->launcher->launch($terminalChat, $start, $provider, new Some($previousRunId));

        yield new PublishAgentFilesCommand([$terminalChat->agent_actor_id]);

        return $terminalChat;
    }
}
