<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Agents\Models\AgentProject;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectChoicesDataResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Contracts\AgentCatalogue;
use Domain\Chat\Data\AgentProjectsData;

/**
 * The projects one agent is given and those the owner can give it, read when its Projects dialog opens; only the owner
 * reads them, and only of an agent the owner can see.
 *
 * @deprecated
 */
final readonly class AgentProjectsRead
{
    public function __construct(

        private ProjectChoicesDataResolver $choices,
        private AgentCatalogue $agents,

    ) {}

    public function of(string $agentId): AgentProjectsData
    {
        $this->agents->visibleAgent($agentId);
        $agent = AgentResolver::one($agentId)->resolve();
        $session = $agent->latestSession;
        $folderId = $session?->host_machine_folder_id;
        $assigned = $agent->projectRecords;
        $folder = $session?->hostMachineFolder;

        return AgentProjectsData::from([
            'agentId' => $agent->id,
            'revision' => $agent->project_revision,
            'assigned' => $assigned->map(fn (AgentProject $project) => $project->asResource())->values()->all(),
            'choices' => $this->choices->resolve(),
            'isTerminal' => $folderId !== null,
            'terminalPath' => $folder?->path,
            'terminalHost' => $folder?->host_machine_name,
        ]);
    }
}
