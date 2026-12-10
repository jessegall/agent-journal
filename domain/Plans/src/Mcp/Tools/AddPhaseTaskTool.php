<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Adds a task at a phase\'s end.')]
final class AddPhaseTaskTool extends CommandTool
{
    protected string $name = 'phases_add_task';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'phase' => $schema->string()->description('The id of the phase.')->required(),
            'task' => $schema->string()->description('The id of the task.')->required(),
        ];
    }

    /**
     * The command the request asks for: adds the task to the phase.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new AddPhaseTaskCommand($actor->getKey(), $request->string('plan')->toString(), $request->string('phase')->toString(), $request->string('task')->toString());
    }
}
