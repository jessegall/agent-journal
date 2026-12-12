<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Takes a task out of a plan.')]
final class RemovePlanTaskTool extends CommandTool
{
    protected string $name = 'plans_remove_task';

    protected string $command = RemovePlanTaskCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'task' => $schema->string()->description('The id of the task.')->required(),
        ];
    }
}
