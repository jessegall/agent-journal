<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('memory.mcp.tools.create.description')]
final class CreateMemoryTool extends CommandTool
{
    protected string $name = 'memories_create';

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
        ];
    }
}
