<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RetryFirstStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\WantedStarts;

#[Handles(RetryFirstStartCommand::class)]
final readonly class RetryFirstStartHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private ProjectsApi $projects,
        private WantedStarts $wanted,
    ) {}

    /**
     * Waits for the program again, while the folder is still linked.
     */
    public function handle(RetryFirstStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $filters = ProjectFilters::all()->withFolderLinks()->only($terminalChat->project_id);

        $this->projects->findFirst($filters)
            ->filter(static fn (ProjectContract $project): bool => $project->isLinkedTo(
                $terminalChat->linked_folder->getOrThrow(TerminalChatRefused::notConnected()),
                $terminalChat->owner_id,
                $terminalChat->machine_name,
                $terminalChat->machine_mark,
            ))
            ->getOrThrow(TerminalChatRefused::notConnected());

        $terminalChat->wantFirstStart();

        foreach ($terminalChat->machine_mark as $mark) {
            $this->wanted->note($mark, $terminalChat->startableFrom());
        }

        $this->agents->awaitMachineStart(
            $terminalChat->agent_actor_id,
            $terminalChat->inbox_id,
            $terminalChat->machine_name,
        );

        return $terminalChat->asResource();
    }
}
