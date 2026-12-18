<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\RunningWorkSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Override;

/**
 * The storage work of every project that goes on now, such as a backup, a copy or a delete.
 */
final readonly class RunningStorageWork implements RunningWorkSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runningWork(): array
    {
        $lines = [];

        foreach (Project::query()->havingRunningOperations()->get()->load('runningOperations') as $project) {
            foreach ($project->runningOperations as $operation) {
                $lines[] = self::lineOf($project, $operation);
            }
        }

        return $lines;
    }

    /**
     * The line of the work: what it does and in which project.
     */
    private static function lineOf(Project $project, StorageOperation $operation): string
    {
        return __('projects.running_storage_work.line', [
            'type' => $operation->type->value,
            'number' => $project->number,
        ]);
    }
}
