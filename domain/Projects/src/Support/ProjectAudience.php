<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Records\Contracts\AudienceSource;
use App\Engine\Records\Dto\Audience;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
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

    public function __construct(private WorkingProjectReader $working) {}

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
        return Project::query()
            ->newestNumberFirst()
            ->limit(self::PROJECT_MAXIMUM)
            ->pluck('name', 'id')
            ->sort()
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

        return Project::query()->whereKey(array_column($ofProjects, 'id'))->pluck('name', 'id')->all();
    }
}
