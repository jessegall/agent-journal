<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Memory\Commands\SaveMemory\SaveMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('memories_save')]
#[DispatchesCommand(SaveMemoryCommand::class)]
#[Description('Save a memory at a weight from 1 to 10.')]
final class SaveMemoryTool extends MemoryWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->required(),
            'weight' => $this->wholeNumberArgument($schema, 10)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): SaveMemoryCommand
    {
        return new SaveMemoryCommand($arguments->text('text'), $arguments->positiveInteger('weight', 10));
    }
}
