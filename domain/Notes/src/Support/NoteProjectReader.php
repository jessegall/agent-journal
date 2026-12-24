<?php

declare(strict_types=1);

namespace Domain\Notes\Support;

use App\Engine\Options\Option;
use Domain\Notes\Models\Note;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the names of the projects notes are kept with, those of a group of notes in one read.
 */
final readonly class NoteProjectReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The name of the project, if it still exists.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function findName(string $projectId): Option
    {
        $filters = ProjectFilters::all()->only($projectId);

        return Option::fromValue($this->projects->findMany($filters, new ProjectNames())->get($projectId))
            ->map(static fn (ProjectName $project): string => $project->name);
    }

    /**
     * Supplies each note with the name of its project, also when it has none.
     *
     * @param  Collection<int, Note>  $notes
     */
    public function load(Collection $notes): void
    {
        $ids = $notes->flatMap(static fn (Note $note): array => [...$note->project_id])->unique()->values()->all();
        $projects = $this->projects->findMany(ProjectFilters::all()->only($ids), new ProjectNames());
        $names = $projects->map(static fn (ProjectName $project): string => $project->name);

        foreach ($notes as $note) {
            $name = $note->project_id->flatMap(static fn (string $id): Option => Option::fromValue($names->get($id)));

            $note->withProjectName($name);
        }
    }
}
