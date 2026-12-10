<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a phase; its tasks leave the plan.')]
final class DeletePhaseTool extends CommandTool
{
    protected string $name = 'phases_delete';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'phase' => $schema->string()->description('The id of the phase.')->required(),
        ];
    }

    /**
     * The command the request asks for: deletes the phase.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeletePhaseCommand($actor->getKey(), $request->string('plan')->toString(), $request->string('phase')->toString());
    }
}
