<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentProjects;

use App\Agents\Commands\KeepAgentProjects\KeepAgentProjectsCommand;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;

/**
 * Refuses an agent whose latest session runs in a terminal folder, checks each folder the agent newly works in or
 * works in another mode, and places the agent in the set.
 */
#[Atomic]
final readonly class SetAgentProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, KeepAgentProjectsCommand, mixed, bool>
     *
     * @throws AgentProjectChangeRefused when the agent's projects are fixed by its terminal folder
     * @throws ProjectFolderRefused when a chosen folder is not ready or does not offer its mode
     */
    public function handle(SetAgentProjectsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $this->assertNotInTerminal($agent);

        $before = $agent->project_set;

        $projects = $command->projects;

        if ($before->equals($projects)) {
            return false;
        }

        $this->assertFoldersUsable($projects->changedFrom($before));

        yield new KeepAgentProjectsCommand($agent->id, $projects);

        return true;
    }

    /**
     * @param  list<AgentProjectChoiceData>  $choices
     *
     * @throws ProjectFolderRefused when a folder is not ready or does not offer its mode
     */
    private function assertFoldersUsable(array $choices): void
    {
        foreach ($choices as $choice) {
            $this->assertUsable($choice);
        }
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    private function assertUsable(AgentProjectChoiceData $choice): void
    {
        $project = ProjectResolver::option($choice->projectId)->locked()->resolve();
        $notReady = ProjectFolderRefused::notReady($choice->projectId);
        $folder = $project->flatMap($this->folderOf(...))->getOrThrow($notReady);

        $folder->assertUsableIn($choice->mode);
    }

    /**
     * @return Option<ProjectFolder>
     */
    private function folderOf(Project $project): Option
    {
        return Option::fromValue($project->folders->first());
    }

    /**
     * Refuses a change for an agent whose latest session runs in a terminal folder, which keeps its projects fixed.
     *
     * @throws AgentProjectChangeRefused
     */
    private function assertNotInTerminal(Agent $agent): void
    {
        $unlocked = AgentResolver::one($agent->id)->resolve();
        $session = Option::fromValue($unlocked->latestSession);
        $inTerminal = $session->filter(static fn (AgentSession $latest) => $latest->host_machine_folder_id !== null);

        if ($inTerminal->isDefined()) {
            throw AgentProjectChangeRefused::terminalFolderIsFixed();
        }
    }
}
