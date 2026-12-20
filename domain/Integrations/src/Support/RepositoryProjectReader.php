<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;

/**
 * Reads a project together with its repository.
 */
final readonly class RepositoryProjectReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The project with the id; none when it is gone.
     *
     * @param  string  $projectId
     * @return Option<ProjectContract>
     */
    public function find(string $projectId): Option
    {
        return Option::fromValue($this->matching($projectId)->first());
    }

    /**
     * The project with the id, which must be there.
     */
    public function findOrFail(string $projectId): ProjectContract
    {
        return $this->matching($projectId)->sole();
    }

    /**
     * The projects with the id: one, or none.
     *
     * @param  string  $projectId
     * @return Collection<string, covariant ProjectContract>
     */
    private function matching(string $projectId): Collection
    {
        return $this->projects->findMany(ProjectFilters::all()->withRepository()->only($projectId));
    }
}
