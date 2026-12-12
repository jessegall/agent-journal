<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a phase at a plan\'s end.')]
final class CreatePhaseTool extends CommandTool
{
    protected string $name = 'phases_create';

    protected string $command = CreatePhaseCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'title' => $schema->string()->description('What the phase does, in one line.')->required(),
            'goal' => $schema->string()->description('What is true when the phase is done.')->required(),
        ];
    }
}
