<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\GivenTextReader;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\KeepsAnswer;
use App\Mcp\ToolCommandInput;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskRead;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskOverviewMark;
use Domain\Tasks\Support\TaskOverviewReader;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WholeOutput]
#[AlwaysLoaded]
#[Name('tasks_update')]
#[Description('tasks.mcp.tools.update.description')]
final class UpdateTaskTool extends CommandTool implements KeepsAnswer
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
        private readonly CommandBus $commands,
        private readonly GivenTextReader $given,
        private readonly RecordTypeRegistry $recordTypes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        $isBlock = $request->string('status')->toString() === TaskStatus::Blocked->value;
        $reason = $request->string('reason')->trim();

        if (! $isBlock || $reason->isEmpty() || $request->hasAny(['waitsFor', 'until', 'check'])) {
            return new None();
        }

        if (preg_match('/\b(?:task|question|plan|process)(?::| )[0-9A-Za-z]+/', $reason->toString(), $named) === 1) {
            return new Some(__('tasks.mcp.tools.update.no_opener_named', ['record' => $named[0]]));
        }

        return new Some(__('tasks.mcp.tools.update.no_opener'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepAnswer(Request $request, string $answer): void
    {
        $data = CreateTaskLogData::new(text: $answer);

        $this->commands->dispatch(new CreateTaskLogCommand($request->string('task')->toString(), $data));
    }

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
                ->max(TaskPriority::PRIORITY_MAX)
                ->description(__('tasks.mcp.tools.create.priority.description')),
            'complexity' => $schema->integer()
                ->min(TaskComplexity::LOWEST)
                ->max(TaskComplexity::HIGHEST)
                ->description(__('tasks.mcp.tools.create.complexity.description')),
            'reason' => $schema->string()->description(__('tasks.mcp.tools.update.reason.description')),
            'waitsFor' => $schema->array()
                ->items($schema->string())
                ->description(__('tasks.mcp.tools.update.waits_for.description')),
            'until' => $schema->string()->description(__('tasks.mcp.tools.update.until.description')),
            'check' => $schema->string()->description(__('tasks.mcp.tools.update.check.description')),
            'opensWhen' => $schema->string()
                ->enum(OpensWhen::class)
                ->description(__('tasks.mcp.tools.update.opens_when.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $this->startsTask = $request->string('status')->toString() === TaskStatus::Started->value;

        if ($request->string('status')->toString() !== TaskStatus::Blocked->value) {
            return parent::commandFor($request);
        }

        return new CommandBuilder()->build(BlockTaskCommand::class, new ToolCommandInput($request, $this->recordTypes));
    }

    /**
     * The task as it stands now. One that is started comes whole, or short when the agent holds it as it is written now.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($this->startsTask && $result instanceof TaskResource) {
            return $this->startedAnswerOf($result);
        }

        return parent::outputOf($result);
    }

    /**
     * What an agent reads about the task it just started.
     *
     * @param  TaskResource  $task
     * @return array<string, mixed>
     */
    private function startedAnswerOf(TaskResource $task): array
    {
        $overview = $this->overviews->overviewOf($task->id);
        $actor = $this->current->actor();
        $key = TaskOverviewMark::keyOf($task->id);
        $mark = TaskOverviewMark::of($overview);
        $isHeld = $this->given->markOf($actor, $key)->filter(static fn (string $held): bool => $held === $mark);

        $this->events->dispatch(new TaskRead($task->id, $actor->actorId()));
        $this->commands->dispatch(new KeepGivenTextCommand($actor->actorId(), $key, $mark));

        if ($isHeld->isEmpty()) {
            return $overview;
        }

        return [
            ...Arr::only($overview, ['task', 'number', 'status', 'next']),
            'note' => __('tasks.mcp.tools.update.held'),
        ];
    }
}
