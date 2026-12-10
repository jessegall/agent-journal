<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Projects\Contracts\ProjectDestination;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskTextLimit;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('tasks_create')]
#[DispatchesCommand(CreateTaskCommand::class)]
#[Description('Open a task with its title and brief.')]
final class CreateTaskTool extends TaskWriteTool
{
    use CreatesInSelectedProject;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(TaskTextLimit::Title->value)->required(),
            'brief' => $schema->string()->max(TaskTextLimit::Note->value)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CreateTaskCommand
    {
        $title = $arguments->text('title');
        $brief = $arguments->text('brief');

        return new CreateTaskCommand(
            title: $title,
            brief: $brief,
            projectId: $this->selectedProject(),
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $taskId = $replied->get();

        return ToolResult::succeeded([TaskReadResult::ID_ARGUMENT => $taskId]);
    }

    /**
     * The calling agent's project, which the task belongs to.
     */
}
