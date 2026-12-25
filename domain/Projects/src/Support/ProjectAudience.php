<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Records\Contracts\AudienceSource;
use App\Engine\Records\Dto\Audience;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Override;

/**
 * Has an agent find what is shared with the project it works in, and names that project to others.
 */
final readonly class ProjectAudience implements AudienceSource
{
    /**
     * The most projects it offers, the newest ones.
     */
    private const int PROJECT_MAXIMUM = 500;

    public function __construct(private WorkingProjectReader $working, private ProjectsApi $projects) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function audiencesOf(string $actorId): array
    {
        return array_map(Audience::ofProject(...), [...$this->working->projectOf($actorId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offered(): array
    {
        return $this->projects->findMany(ProjectFilters::all()->limit(self::PROJECT_MAXIMUM), new ProjectNames())
            ->sortBy(static fn (ProjectName $project): string => $project->name)
            ->keys()
            ->map(Audience::ofProject(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesOf(array $audiences): array
    {
        $ofProjects = array_filter($audiences, static fn (Audience $audience): bool => $audience->isProject());

        if ($ofProjects === []) {
            return [];
        }

        return $this->projects
            ->findMany(ProjectFilters::all()->only(array_column($ofProjects, 'id')), new ProjectNames())
            ->map(static fn (ProjectName $project): string => $project->name)
            ->all();
    }
}
