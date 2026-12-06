<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Sessions\Contracts\AgentCatalogue;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\AgentProjectsData;

/**
 * The projects one agent is given and those the owner can give it, read when its Projects dialog opens; only the owner
 * reads them, and only of an agent the owner can see.
 */
final readonly class AgentProjectsLoader
{
    public function __construct(
        private ProjectChoicesResolver $choices,
        private AgentCatalogue $agents,
        #[Resolver]
        private AgentResolver $agentResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private AgentProjectResolver $agentProjectResolver,
        #[Resolver]
        private HostMachineFolderResolver $hostMachineFolderResolver,
    ) {}

    public function __invoke(AgentInput $input): AgentProjectsData
    {
        $this->agents->visibleAgent($input->agentId);
        $agent = $this->agentResolver->oneById($input->agentId)->resolve();
        $session = $this->agentSessionResolver->latestFor($agent->id)->optional()->resolve()->getOrElse(null);
        $folderId = $session?->host_machine_folder_id;
        $assigned = array_values($this->agentProjectResolver->forAgent($agent->id)->many()->resolve()->all());
        $folder = null;

        if ($folderId !== null) {
            $folder = $this->hostMachineFolderResolver->linkedWithId($folderId)->optional()->resolve()->getOrElse(null);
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
