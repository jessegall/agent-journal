<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Domain\Tasks\Exceptions\TaskRefused;

/**
 * Finds the project a task goes to.
 */
final readonly class TaskProjects
{
    public function __construct(private RecordTypeRegistry $types, private ProjectsApi $projects) {}

    /**
     * The id of the project of the name, or of the one that holds its folder; none for the choice of no project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function named(string $name): Option
    {
        if ($name === ProjectRecords::NO_PROJECT) {
            return new None();
        }

        $projectId = $this->projects->findById($this->types->idOf(Project::class, $name))
            ->map(static fn (ProjectContract $project): string => $project->joinedProjectId->getOrElse($project->id));

        return new Some($projectId->getOrThrow(TaskRefused::projectGone()));
    }
}
