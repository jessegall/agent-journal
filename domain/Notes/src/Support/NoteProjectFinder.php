<?php

declare(strict_types=1);

namespace Domain\Notes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordTypeRegistry;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;

/**
 * Finds the project a note is kept with, and names those it can be kept with.
 */
final readonly class NoteProjectFinder
{
    /**
     * The most projects a form offers, the newest ones.
     */
    private const int PROJECT_MAXIMUM = 500;

    public function __construct(
        private RecordTypeRegistry $types,
        private ProjectsApi $projects,
        private WorkingProjectReader $workingProjects,
    ) {}

    /**
     * The id of the project of the name, or of the one that holds its folder; refused when there is none.
     */
    public function named(string $name): string
    {
        return $this->projects->findById($this->types->idOf(Project::class, $name))
            ->map(static fn (ProjectContract $project): string => $project->joinedProjectId->getOrElse($project->id))
            ->getOrThrow(NoteRefused::projectGone());
    }

    /**
     * The id of the project of the name; none for the choice of no project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function chosen(string $name): Option
    {
        if ($name === ProjectRecords::NO_PROJECT) {
            return new None();
        }

        return new Some($this->named($name));
    }

    /**
     * The id of the project the actor works in; refused while it works in none.
     */
    public function ofWork(Actor $actor): string
    {
        return $this->workingProjects->projectOf($actor->actorId())->getOrThrow(NoteRefused::withoutProject());
    }

    /**
     * Each project, as the options of a form.
     *
     * @return list<CreationOptionData>
     */
    public function choices(): array
    {
        $projects = $this->projects->findMany(ProjectFilters::all()->limit(self::PROJECT_MAXIMUM));

        return $projects->map(self::choiceOf(...))->values()->all();
    }

    /**
     * The project as an option with its name.
     */
    private static function choiceOf(ProjectContract $project): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $project->id,
            'label' => $project->name,
            'icon' => Icon::Project,
        ]);
    }
}
