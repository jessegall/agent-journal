<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Projects\Contracts\WorkingProjectReader;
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
#[Name(self::NAME)]
#[Description('tasks.mcp.tools.index.description')]
final class IndexTasksTool extends IndexTool
{
    public const string NAME = 'tasks_index';

    public function __construct(
        private readonly CurrentActor $current,
        private readonly WorkingProjectReader $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::cases();
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        $tasks = Task::query()->asListed()->withDecidedPriorities();

        $isOfProject = $request->string('owner')->exactly(OwnerGroup::Project->value);

        if ($isOfProject && ! $request->has('number')) {
            $tasks->whereIn('project_id', [...$this->projects->projectOf($this->current->actor()->actorId())]);
        }

        return $tasks;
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
            'priority' => $record->priorityThatCounts(),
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
