<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Writes a log line on a task.')]
final class CreateTaskLogTool extends CommandTool
{
    protected string $name = 'task_logs_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task.')->required(),
            'text' => $schema->string()->description('Where the work stands.')->required(),
            'important' => $schema->boolean()->description('Whether the work differs from what the task asked.'),
        ];
    }

    /**
     * Builds the command that writes the log line.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $text = $request->string('text')->toString();
        $isImportant = $request->boolean('important');
        $data = CreateTaskLogData::validateAndCreate(['text' => $text, 'isImportant' => $isImportant]);

        return new CreateTaskLogCommand($actor->getKey(), $request->string('task')->toString(), $data);
    }
}
