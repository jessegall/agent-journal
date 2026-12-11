<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Projects\Models\Project;
use PhpOption\None;

/**
 * Finds the project records whose name holds the words.
 */
final readonly class ProjectSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $projectRecords = Project::query()->containingWords($words)->limit($limit)->get();

        return array_values($projectRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a project.
     */
    private static function hitOf(Project $project): SearchHit
    {
        $address = route('projects.show', $project->id);
        $record = RecordReference::of($project);

        return new SearchHit(
            $record,
            "#{$project->number} {$project->name}",
            None::create(),
            $address,
        );
    }
}
