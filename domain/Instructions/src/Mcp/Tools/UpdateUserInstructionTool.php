<?php

declare(strict_types=1);

namespace Domain\Instructions\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('instructions_update')]
#[Description('instructions.mcp.tools.update.description')]
#[Policy(UserInstruction::class, Authorize::Update)]
final class UpdateUserInstructionTool extends CommandTool
{
    protected string $command = UpdateUserInstructionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'instruction' => $schema->string()
                ->description(__('instructions.mcp.tools.update.instruction'))
                ->required(),
            'name' => $schema->string()->description(__('instructions.mcp.tools.update.name')),
            'body' => $schema->string()->description(__('instructions.mcp.tools.update.body')),
            'enabled' => $schema->boolean()->description(__('instructions.mcp.tools.update.enabled')),
        ];
    }
}
