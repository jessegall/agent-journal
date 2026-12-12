<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Adds a task at a phase\'s end.')]
final class AddPhaseTaskTool extends CommandTool
{
    protected string $name = 'phases_add_task';

    protected string $command = AddPhaseTaskCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'phase' => $schema->string()->description('The id of the phase.')->required(),
            'task' => $schema->string()->description('The id of the task.')->required(),
        ];
    }
}
