<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Task>
 */
#[Name('tasks_index')]
#[Description('tasks.mcp.tools.index.description')]
final class IndexTasksTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Task::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'status' => $record->status->value,
            'priority' => $record->priority,
            'complexity' => $record->complexity->getOrElse(null),
        ];
    }

    #[Override]
    protected function detailsOf(Model $record): array
    {
        return [
            'brief' => $record->brief->getOrElse(null),
            'outcome' => $record->outcome->getOrElse(null),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return TaskListFilter::class;
    }
}
