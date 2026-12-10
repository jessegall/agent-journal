<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Http\Resolvers\Projects\ProjectCataloguePageResolver;
use App\Deprecated\Projects\Dtos\CataloguePage;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\IdListPage;

/**
 * The installation owner's projects as an agent sees them: every project in id order, with the agent's access to
 * each and whether it works in it now. It reads past the current-project scope, which ordinary records keep.
 *
 * @deprecated
 */
final readonly class ProjectCatalogue
{
    public function pageFor(string $agentId, string|null $afterId, int $limit): CataloguePage
    {
        $idPage = new IdListPage($afterId, $limit);
        $projects = ProjectCataloguePageResolver::of($idPage)->resolve()->values();
        $page = $projects->take($limit);
        $agent = AgentResolver::one($agentId)->resolve();

        $listed = [...$page->map(fn (Project $project) => [
            'id' => $project->id,
            'label' => $project->label,
            'current' => $agent->project_id === $project->id,
            'folder' => $agent->project_id === $project->id ? $project->container_folder : null,
        ])];

        $lastShown = $page->last();
        $nextAfterId = $lastShown !== null && count($projects) > $limit ? $lastShown->id : null;

        return new CataloguePage($listed, $nextAfterId, $agent->project_revision);
    }
}
