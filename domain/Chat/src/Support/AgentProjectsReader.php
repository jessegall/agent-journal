<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentSession;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Projects\ConnectionsOwnerAccess;
use App\Projects\Models\HostMachineFolder;
use Domain\Chat\Data\AgentProjectsData;

final readonly class AgentProjectsReader
{
    public function __construct(private ProjectChoicesResolver $choices, private ConnectionsOwnerAccess $access) {}

    public function read(string $agentId): AgentProjectsData|null
    {
        if (! $this->access->isGranted()) {
            return null;
        }

        $agent = Agent::findExisting($agentId);
        $session = AgentSession::findLatestOf($agent->id);
        $folderId = $session?->host_machine_folder_id;
        $assigned = AgentProject::findOfAgent($agent->id);
        $folder = null;

        if ($folderId !== null) {
            $folder = HostMachineFolder::findLinkedWithId($folderId);
        }

        return AgentProjectsData::from([
            'agentId' => $agent->id,
            'revision' => $agent->project_revision,
            'assigned' => array_map(fn (AgentProject $project) => $project->asResource(), $assigned),
            'choices' => $this->choices->resolve(),
            'isTerminal' => $folderId !== null,
            'terminalPath' => $folder?->path,
        ]);
    }
}
