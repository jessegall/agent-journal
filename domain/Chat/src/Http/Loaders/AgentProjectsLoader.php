<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentSession;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Projects\Models\HostMachineFolder;
use App\Sessions\Contracts\AgentCatalogue;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\AgentProjectsData;

/**
 * The projects one agent is given and those the owner can give it, read when its Projects dialog opens; only the owner
 * reads them, and only of an agent the owner can see.
 */
final readonly class AgentProjectsLoader
{
    public function __construct(private ProjectChoicesResolver $choices, private AgentCatalogue $agents) {}

    public function __invoke(AgentInput $input): AgentProjectsData
    {
        $this->agents->visibleAgent($input->agentId);
        $agent = Agent::findExisting($input->agentId);
        $session = AgentSession::findLatestOf($agent->id);
        $folderId = $session?->host_machine_folder_id;
        $assigned = AgentProject::findOfAgent($agent->id);
        $folder = null;

        if ($folderId !== null) {
            $folder = HostMachineFolder::findLinkedWithId($folderId)->getOrElse(null);
        }

        return AgentProjectsData::from([
            'agentId' => $agent->id,
            'revision' => $agent->project_revision,
            'assigned' => array_map(fn (AgentProject $project) => $project->asResource(), $assigned),
            'choices' => $this->choices->resolve(),
            'isTerminal' => $folderId !== null,
            'terminalPath' => $folder?->path,
            'terminalHost' => $folder?->host_machine_name,
        ]);
    }
}
