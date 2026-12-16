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
use Override;

/**
 * @extends IndexTool<Task>
 */
#[Description('tasks.mcp.tools.index.description')]
final class IndexTasksTool extends IndexTool
{
    protected string $name = 'tasks_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Task::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'task' => $record->number,
            'title' => $record->title,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return TaskListFilter::class;
    }
}
