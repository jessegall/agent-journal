<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[Name('memories_create')]
#[Description('memory.mcp.tools.create.description')]
final class CreateMemoryTool extends CommandTool
{
    protected string $command = CreateMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description(__('memory.mcp.tools.create.text.description'))->required(),
            'weight' => $schema->integer()->description(__('memory.mcp.tools.create.weight.description'))->required(),
            'permanent' => $schema->boolean()->description(__('memory.mcp.tools.create.permanent.description')),
        ];
    }
}
