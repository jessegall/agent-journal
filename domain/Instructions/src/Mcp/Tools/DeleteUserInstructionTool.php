<?php

declare(strict_types=1);

namespace Domain\Instructions\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('instructions_delete')]
#[Description('instructions.mcp.tools.delete.description')]
#[Policy(UserInstruction::class, Authorize::Delete)]
final class DeleteUserInstructionTool extends CommandTool
{
    protected string $command = DeleteUserInstructionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'instruction' => $schema->string()
                ->description(__('instructions.mcp.tools.delete.instruction'))
                ->required(),
        ];
    }
}
