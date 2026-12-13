<?php

declare(strict_types=1);

namespace Domain\Instructions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('instructions.mcp.tools.delete.description')]
final class DeleteUserInstructionTool extends CommandTool
{
    protected string $name = 'instructions_delete';

    protected string $command = DeleteUserInstructionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'instruction' => $schema->string()->description(__('instructions.mcp.tools.delete.instruction'))->required(),
        ];
    }
}
