<?php

declare(strict_types=1);

namespace App\Projects;

use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Projects\Project;
use App\Projects\Values\CataloguePage;
use App\Sessions\Values\FrozenGrant;

/**
 * The installation owner's projects as an agent sees them: every project in id order, with the agent's access to
 * each and whether it works in it now. It reads past the current-project scope, which ordinary records keep.
 */
final readonly class ProjectCatalogue
{
    private const string NO_GRANT = 'off';

    public function pageFor(string $agentId, string|null $afterId, int $limit): CataloguePage
    {
        $projects = Project::findCataloguePage($afterId, $limit + 1);
        $page = array_slice($projects, 0, $limit);
        $agent = Agent::query()->findOrFail($agentId);
        $projectIds = array_map(fn (Project $project) => $project->id, $page);
        $grants = AgentProjectGrant::findOfAgentIn($agent->id, $projectIds);

        $listed = array_map(fn (Project $project) => [
            'id' => $project->id,
            'label' => $project->label,
            'access' => array_key_exists($project->id, $grants)
                ? $grants[$project->id]->access->value
                : self::NO_GRANT,
            'current' => $agent->project_id === $project->id,
            'folder' => array_key_exists($project->id, $grants) ? FrozenGrant::PROJECTS_FOLDER."/{$project->id}" : null,
        ], $page);

        $lastShown = array_last($page);
        $nextAfterId = $lastShown !== null && count($projects) > $limit ? $lastShown->id : null;

        return new CataloguePage($listed, $nextAfterId, $agent->project_revision);
    }
}
