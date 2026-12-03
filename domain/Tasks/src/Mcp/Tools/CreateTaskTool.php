<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArguments;
use App\Projects\Contracts\ProjectDestination;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskTextLimit;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\None;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('tasks_create')]
#[Dispatches(CreateTaskCommand::class)]
#[Description('Open a task with its title and brief.')]
final class CreateTaskTool extends TaskWriteTool
{
    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(TaskTextLimit::Title->value)->required(),
            'brief' => $schema->string()->max(TaskTextLimit::Note->value)->required(),
        ];
    }

    protected function command(ToolArguments $arguments): CreateTaskCommand
    {
        $title = $arguments->text('title');
        $brief = $arguments->text('brief');

        return new CreateTaskCommand(
            $title,
            $brief,
            $this->projectId(),
        );
    }

    protected function present(mixed $taskId): ToolResult
    {
        return ToolResult::succeeded([TaskReadResult::ID_ARGUMENT => $taskId]);
    }

    /**
     * The calling agent's project, which the task belongs to.
     */
    private function projectId(): string
    {
        return $this->destination->projectFor(None::create());
    }
}
