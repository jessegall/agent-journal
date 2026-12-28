<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRead;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskOverviewReader;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WholeOutput]
#[AlwaysLoaded]
#[Name('tasks_update')]
#[Description('tasks.mcp.tools.update.description')]
final class UpdateTaskTool extends CommandTool
{
    protected string $command = UpdateTaskCommand::class;

    /**
     * Whether this call starts the task.
     */
    private bool $startsTask = false;

    public function __construct(
        private readonly TaskOverviewReader $overviews,
        private readonly CurrentActor $current,
        private readonly Dispatcher $events,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.update.task.description'))->required(),
            'title' => $schema->string()->description(__('tasks.mcp.tools.update.title.description')),
            'brief' => $schema->string()->description(__('tasks.mcp.tools.update.brief.description')),
            'status' => $schema->string()
                ->enum(TaskStatus::class)
                ->description(__('tasks.mcp.tools.update.status.description')),
            'outcome' => $schema->string()->description(__('tasks.mcp.tools.update.outcome.description')),
            'priority' => $schema->integer()
                ->min(TaskPriority::LOWEST)
                ->max(TaskPriority::HIGHEST)
                ->description(__('tasks.mcp.tools.create.priority.description')),
            'complexity' => $schema->integer()
                ->min(TaskComplexity::LOWEST)
                ->max(TaskComplexity::HIGHEST)
                ->description(__('tasks.mcp.tools.create.complexity.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $this->startsTask = $request->string('status')->toString() === TaskStatus::Started->value;

        return parent::commandFor($request);
    }

    /**
     * The task as it stands now; one that is started comes with everything written about it.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($this->startsTask && $result instanceof TaskResource) {
            $overview = $this->overviews->overviewOf($result->id);

            $this->events->dispatch(new TaskRead($result->id, $this->current->actor()->actorId()));

            return $overview;
        }

        return parent::outputOf($result);
    }
}
