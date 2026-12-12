<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes a phase; its tasks leave the plan.')]
final class DeletePhaseTool extends CommandTool
{
    protected string $name = 'phases_delete';

    protected string $command = DeletePhaseCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'phase' => $schema->string()->description('The id of the phase.')->required(),
        ];
    }
}
