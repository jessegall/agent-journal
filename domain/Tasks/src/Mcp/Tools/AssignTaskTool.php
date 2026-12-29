<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\AddsRemark;
use App\Mcp\Contracts\KeepsAnswer;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Mcp\Concerns\AsksAboutModels;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('tasks_assign')]
#[UseWords('tasks.mcp.tools.assign.done')]
#[Description('tasks.mcp.tools.assign.description')]
final class AssignTaskTool extends CommandTool implements AddsRemark, KeepsAnswer
{
    use AsksAboutModels;

    protected string $command = AssignTaskCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description(__('tasks.mcp.tools.assign.task.description'))->required(),
            'holder' => $schema->string()->description(__('tasks.mcp.tools.assign.holder.description'))->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    private function taskNamesIn(Request $request): array
    {
        return [$request->string('task')->trim()->toString()];
    }
}
