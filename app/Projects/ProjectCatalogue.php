<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Models\Agent;
use App\Projects\Dtos\CataloguePage;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The installation owner's projects as an agent sees them: every project in id order, with the agent's access to
 * each and whether it works in it now. It reads past the current-project scope, which ordinary records keep.
 */
final readonly class ProjectCatalogue
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectResolver $project,

    ) {}

    public function pageFor(string $agentId, string|null $afterId, int $limit): CataloguePage
    {
        $projects = array_values($this->project->cataloguePage($afterId, $limit + 1)->many()->resolve()->all());
        $page = array_slice($projects, 0, $limit);
        $agent = AgentResolver::one($agentId)->resolve();

        $listed = array_map(fn (Project $project) => [
            'id' => $project->id,
            'label' => $project->label,
            'current' => $agent->project_id === $project->id,
            'folder' => $agent->project_id === $project->id ? $project->container_folder : null,
        ], $page);

        $lastShown = array_last($page);
        $nextAfterId = $lastShown !== null && count($projects) > $limit ? $lastShown->id : null;

        return new CataloguePage($listed, $nextAfterId, $agent->project_revision);
    }
}
