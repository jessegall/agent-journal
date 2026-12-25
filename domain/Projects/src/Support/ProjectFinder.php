<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Records\RecordTypeRegistry;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use Domain\Projects\Contracts;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Override;

/**
 * Finds a project by what names it, and gives those that can be chosen.
 */
final readonly class ProjectFinder implements Contracts\ProjectFinder
{
    /**
     * The most projects that are offered, the newest ones.
     */
    private const int CHOICE_MAXIMUM = 500;

    public function __construct(private RecordTypeRegistry $types, private Contracts\ProjectsApi $projects) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idNamed(string $name): Option
    {
        return Project::findById($this->types->idOf(Project::class, $name))
            ->map(static fn (Project $project): string => $project->joined_project_id ?? $project->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        return $this->projects->findMany(ProjectFilters::all()->limit(self::CHOICE_MAXIMUM))
            ->map(self::choiceOf(...))
            ->values()
            ->all();
    }

    /**
     * The project as a choice with its name.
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
