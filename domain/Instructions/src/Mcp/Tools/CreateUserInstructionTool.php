<?php

declare(strict_types=1);

namespace Domain\Instructions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('instructions_create')]
#[Description('instructions.mcp.tools.create.description')]
final class CreateUserInstructionTool extends CommandTool
{
    protected string $command = CreateUserInstructionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('instructions.mcp.tools.create.name'))->required(),
            'body' => $schema->string()->description(__('instructions.mcp.tools.create.body'))->required(),
            'enabled' => $schema->boolean()->description(__('instructions.mcp.tools.create.enabled')),
        ];
    }
}
