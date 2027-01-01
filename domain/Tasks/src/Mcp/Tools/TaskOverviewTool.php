<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Domain\Tasks\Support\TaskOverviewMark;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * One task as an agent works from it: its brief, where it stands, all that was written about it and the next step.
 */
#[WholeOutput]
#[Name(self::NAME)]
#[UseWords('tasks.mcp.tools.overview.done')]
#[Description('tasks.mcp.tools.overview.description')]
final class TaskOverviewTool extends CommandTool
{
    public const string NAME = 'task_overview';

    protected string $command = ReadTaskCommand::class;

    public function __construct(private readonly CurrentActor $current, private readonly CommandBus $commands) {}

    /**
     * The task to read.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['task' => $schema->string()->description(__('tasks.mcp.tools.overview.task.description'))->required()];
    }

    /**
     * The task whole, marked as given to the agent.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (is_array($result)) {
            $id = RecordReference::fromText($result['task'])->id;
            $actorId = $this->current->actor()->actorId();

            $key = TaskOverviewMark::keyOf($id);

            $this->commands->dispatch(new KeepGivenTextCommand($actorId, $key, TaskOverviewMark::of($result)));
        }

        return parent::outputOf($result);
    }
}
