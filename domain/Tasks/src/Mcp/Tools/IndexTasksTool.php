<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Http\Filters\WhoseTasks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskHolderReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
    public function __construct(private readonly CurrentActor $current, private readonly TaskHolderReader $holders) {}

    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return [
            'whose' => $schema->string()
                ->enum(WhoseTasks::class)
                ->description(__('tasks.mcp.tools.index.whose.description')),
        ];
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        $whose = $request->enum('whose', WhoseTasks::class) ?? WhoseTasks::Own;

        if ($request->has('number')) {
            $tasks = Task::query();
        } else {
            $tasks = $this->holders->tasksFor($this->current->actor()->actorId(), $whose);
        }

        return $tasks->with('holder')->withProject()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'label' => $record->label(),
            'title' => $record->title,
            'status' => $record->status->value,
            'holder' => $record->holderName(),
            'project' => $record->projectName(),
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
