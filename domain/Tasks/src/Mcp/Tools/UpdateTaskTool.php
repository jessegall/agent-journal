<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a task\'s title, brief, status or outcome; what is left out stays.')]
final class UpdateTaskTool extends CommandTool
{
    protected string $name = 'tasks_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task.')->required(),
            'title' => $schema->string()->description('The new title.'),
            'brief' => $schema->string()->description('The new brief.'),
            'status' => $schema->string()->enum(TaskStatus::class)->description('The new status.'),
            'outcome' => $schema->string()->description('What was done, when the status ends the task.'),
        ];
    }

    /**
     * Builds the command that updates the task.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'brief', 'status', 'outcome']);
        $data = UpdateTaskData::validateAndCreate($changes);

        return new UpdateTaskCommand($actor->getKey(), $request->string('task')->toString(), $data);
    }
}
