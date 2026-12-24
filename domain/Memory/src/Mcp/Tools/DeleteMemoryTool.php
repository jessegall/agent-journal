<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('memories_delete')]
#[Description('memory.mcp.tools.delete.description')]
#[Policy(Memory::class, Authorize::Delete)]
final class DeleteMemoryTool extends CommandTool
{
    protected string $command = DeleteMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description(__('memory.mcp.tools.delete.memory.description'))->required(),
        ];
    }
}
