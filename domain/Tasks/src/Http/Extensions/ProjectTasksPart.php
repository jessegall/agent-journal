<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Http\Data\ReaderFieldData;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Says on the page of a project how many tasks it has and how many are still to do.
 */
final readonly class ProjectTasksPart implements ProjectPagePart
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

        return $page->withField(ReaderFieldData::from([
            'label' => __('tasks.project_part.label'),
            'value' => $count,
            'isCopyable' => false,
            'isTime' => false,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [TaskEvent::class];
    }
}
