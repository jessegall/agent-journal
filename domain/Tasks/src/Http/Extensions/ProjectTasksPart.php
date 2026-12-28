<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ReaderFieldData;
use Domain\Projects\Contracts\PlacedProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Models\Project;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Says on the page of a project how many tasks it has and how many are still to do.
 */
final readonly class ProjectTasksPart implements PlacedProjectPagePart
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $tasks = Task::query()->ofProject($projectId);

        $count = __('tasks.project_part.count', [
            'open' => $tasks->clone()->notEnded()->count(),
            'total' => $tasks->count(),
        ]);

        $field = ReaderFieldData::from([
            'label' => __('tasks.project_part.label'),
            'value' => $count,
        ]);

        return $page->withField($field);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEvents(string $projectId): array
    {
        $project = RecordReference::to(Project::class, $projectId);

        return DataResolver::broadcastNamesAt([TaskRecordEvent::class], [$project]);
    }
}
