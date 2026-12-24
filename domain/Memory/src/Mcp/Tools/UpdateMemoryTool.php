<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('memories_update')]
#[Description('memory.mcp.tools.update.description')]
#[Policy(Memory::class, Authorize::Update)]
final class UpdateMemoryTool extends CommandTool
{
    protected string $command = UpdateMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description(__('memory.mcp.tools.update.memory.description'))->required(),
            'text' => $schema->string()->description(__('memory.mcp.tools.update.text.description')),
            'weight' => $schema->integer()->description(__('memory.mcp.tools.update.weight.description')),
            'status' => $schema->string()
                ->enum(MemoryStatus::class)
                ->description(__('memory.mcp.tools.update.status.description')),
        ];
    }
}
