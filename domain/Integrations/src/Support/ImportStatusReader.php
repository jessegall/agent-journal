<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\ProjectFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads how far the imports of repositories came, as their projects keep it.
 */
#[Scoped]
final readonly class ImportStatusReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * How far each import came, by the id of the work that fills its project; one whose project is gone is left out.
     *
     * @param  array<string, string>  $projectIds  the project of each, by the id of that work
     * @return array<string, ImportStatus>
     */
    public function statusesOf(array $projectIds): array
    {
        $filters = ProjectFilters::all()->only(...array_values(array_unique($projectIds)))->withImports();
        $projects = $this->projects->findMany($filters);
        $statuses = [];

        foreach ($projectIds as $fillId => $projectId) {
            $project = array_find(
                [...$projects],
                static fn (ProjectContract $project): bool => $project->id === $projectId,
            );

            foreach (Option::fromValue($project) as $found) {
                $statuses[$fillId] = $found->importStatusOf($fillId);
            }
        }

        return $statuses;
    }

    /**
     * How far the import came that the work fills the project with.
     */
    public function statusOf(string $projectId, string $fillId): ImportStatus
    {
        return $this->statusesOf([$fillId => $projectId])[$fillId] ?? ImportStatus::Failed;
    }
}
