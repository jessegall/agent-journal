<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Mcp\CommandTool;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Takes a task out of a plan.')]
final class RemovePlanTaskTool extends CommandTool
{
    protected string $name = 'plans_remove_task';

    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'task' => $schema->string()->description('The id of the task.')->required(),
        ];
    }

    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new RemovePlanTaskCommand($actor->getKey(), $request->string('plan')->toString(), $request->string('task')->toString());
    }
}
