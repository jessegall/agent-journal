<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates an open task with the next task number.')]
final class CreateTaskTool extends CommandTool
{
    protected string $name = 'tasks_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What the task is, in one line.')->required(),
            'brief' => $schema->string()->description('What to do and when it is done.')->required(),
        ];
    }

    /**
     * Builds the command that creates the task.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $brief = $request->string('brief')->toString();
        $data = CreateTaskData::validateAndCreate(['title' => $title, 'brief' => $brief]);

        return new CreateTaskCommand($actor->getKey(), $data);
    }
}
