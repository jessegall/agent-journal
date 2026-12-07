<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentProjects;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use PhpOption\Option;

/**
 * Refuses an agent whose latest session runs in a terminal folder, checks each folder the agent newly works in or
 * works in another mode, and places the agent in the set.
 */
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
     * @throws AgentProjectChangeRefused when the agent's projects are fixed by its terminal folder
     * @throws ProjectFolderRefused when a chosen folder is not ready or does not offer its mode
     */
    public function handle(SetAgentProjectsCommand $command): bool
    {
        $agent = $this->agent->resolve();

        self::assertNotInTerminal($agent);

        $before = AgentProjectSetData::ofAgent($agent->id);

        $projects = $command->projects;

        if ($before->equals($projects)) {
            return false;
        }

        self::assertFoldersUsable($projects->changedFrom($before));
        $agent->setProjects($projects);

        return true;
    }

    /**
     * @param  list<AgentProjectChoiceData>  $choices
     *
     * @throws ProjectFolderRefused when a folder is not ready or does not offer its mode
     */
    private static function assertFoldersUsable(array $choices): void
    {
        foreach ($choices as $choice) {
            self::assertUsable($choice);
        }
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    private static function assertUsable(AgentProjectChoiceData $choice): void
    {
        $project = ProjectResolver::option($choice->projectId)->locked()->resolve();
        $folder = $project->flatMap(self::folderOf(...))->getOrThrow(ProjectFolderRefused::notReady($choice->projectId));

        $folder->assertUsableIn($choice->mode);
    }

    /**
     * @return Option<ProjectFolder>
     */
    private static function folderOf(Project $project): Option
    {
        return Option::fromValue($project->folders->first());
    }

    /**
     * Refuses a change for an agent whose latest session runs in a terminal folder, which keeps its projects fixed.
     *
     * @throws AgentProjectChangeRefused
     */
    private static function assertNotInTerminal(Agent $agent): void
    {
        $unlocked = AgentResolver::one($agent->id)->resolve();
        $session = Option::fromValue($unlocked->latestSession);
        $inTerminal = $session->filter(static fn (AgentSession $latest) => $latest->host_machine_folder_id !== null);

        if ($inTerminal->isDefined()) {
            throw AgentProjectChangeRefused::terminalFolderIsFixed();
        }
    }
}
