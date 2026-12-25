<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Projects\Contracts;
use Domain\Projects\Models\Project;
use Override;

/**
 * Finds a project by what names it.
 */
final readonly class ProjectFinder implements Contracts\ProjectFinder
{
    public function __construct(private RecordTypeRegistry $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idNamed(string $name): Option
    {
        return Project::findById($this->types->idOf(Project::class, $name))
            ->map(static fn (Project $project): string => $project->joined_project_id ?? $project->id);
    }
}
