<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Projects\Models\Project;
use Override;

/**
 * Finds the project records whose name holds the words.
 */
final readonly class ProjectSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Project::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a project.
     */
    private static function hitOf(Project $project): SearchHit
    {
        return SearchHit::of($project, 'projects.show', "#{$project->number} {$project->name}");
    }
}
